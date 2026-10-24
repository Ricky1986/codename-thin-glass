<?php

namespace app\service;

use RuntimeException;

/**
 * 项目里唯一要发信的地方（绑定安全邮箱）用的小号 SMTP 客户端。
 *
 * 没引第三方库：这里只要「连上去、AUTH LOGIN、发一封纯文本」，用几百行去换
 * PHPMailer 不划算。发信参数全在 .env：
 *   SMTP_HOST       服务器，空着就是没配，send() 直接抛
 *   SMTP_PORT       端口，默认 465
 *   SMTP_SECURE     ssl（465 那种一上来就加密）/ tls（587 那种 STARTTLS）/ none
 *   SMTP_USER       登录名，空着就不做 AUTH
 *   SMTP_PASS       密码 / 授权码
 *   SMTP_FROM       发件地址，默认跟 SMTP_USER 一样
 *   SMTP_FROM_NAME  发件人显示名，默认取实例名
 *
 * 出错一律抛 RuntimeException，由调用方决定怎么跟用户说、记不记日志。
 * 正文是纯文本、base64 编码，不拼 HTML：验证码就一行字。
 */
class Mailer
{
  /** 连接、每读一句回话的超时，秒 */
  private const TIMEOUT = 15;

  /** SMTP_HOST 配没配。配了才值得去走发信流程 */
  public static function configured(): bool
  {
    return trim((string) env('SMTP_HOST', '')) !== '';
  }

  /**
   * 发一封纯文本邮件。失败抛 RuntimeException，消息里带着 SMTP 服务器的原话，
   * 方便 trace 到日志里查；别直接摊给用户看。
   */
  public static function send(string $to, string $subject, string $body): void
  {
    $host = trim((string) env('SMTP_HOST', ''));
    if ($host === '') {
      throw new RuntimeException('SMTP 未配置');
    }

    $port = (int) env('SMTP_PORT', 0);
    if ($port <= 0) {
      $port = 465;
    }

    $secure = strtolower(trim((string) env('SMTP_SECURE', '')));
    if ($secure === '') {
      $secure = $port === 465 ? 'ssl' : 'tls';
    }

    $user = (string) env('SMTP_USER', '');
    $pass = (string) env('SMTP_PASS', '');

    // SMTP_FROM 留空就用登录名：绝大多数邮箱的发件地址就是登录的那个。
    // 不能写成 env('SMTP_FROM', $user)：.env 里键在、值是空串时，默认值不生效
    $from = trim((string) env('SMTP_FROM', ''));
    if ($from === '') {
      $from = $user;
    }

    if ($from === '') {
      throw new RuntimeException('SMTP_FROM 未配置');
    }

    // EHLO 得报一个域名，拿发件地址 @ 后面那段最不容易被服务器挑刺
    $at   = strrpos($from, '@');
    $helo = $at === false ? 'localhost' : substr($from, $at + 1);
    if ($helo === '') {
      $helo = 'localhost';
    }

    $transport = $secure === 'ssl' ? 'ssl://' : '';
    $errno     = 0;
    $errstr    = '';

    $fp = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, self::TIMEOUT);
    if (!$fp) {
      throw new RuntimeException('连不上 SMTP 服务器：' . ($errstr !== '' ? $errstr : '错误码 ' . $errno));
    }

    stream_set_timeout($fp, self::TIMEOUT);

    try {
      // 连上先等服务器报门
      self::expect($fp, [220]);

      self::command($fp, 'EHLO ' . $helo, [250]);

      if ($secure === 'tls') {
        self::command($fp, 'STARTTLS', [220]);

        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
          throw new RuntimeException('STARTTLS 握手失败');
        }

        // 加密之后能力表要重新问一遍
        self::command($fp, 'EHLO ' . $helo, [250]);
      }

      if ($user !== '') {
        self::command($fp, 'AUTH LOGIN', [334]);
        self::command($fp, base64_encode($user), [334]);
        self::command($fp, base64_encode($pass), [235]);
      }

      self::command($fp, 'MAIL FROM:<' . $from . '>', [250]);
      self::command($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
      self::command($fp, 'DATA', [354]);

      if (fwrite($fp, self::message($from, $to, $subject, $body, $helo)) === false) {
        throw new RuntimeException('写入邮件内容失败');
      }

      self::expect($fp, [250]);
    } finally {
      // QUIT 是礼貌，收没收到都不影响这封信已经发出去了
      @fwrite($fp, "QUIT\r\n");
      @fclose($fp);
    }
  }

  /**
   * 拼一封信。头里的中文都做 RFC 2047 编码，正文 base64：
   * 不依赖服务器的 8BITMIME，也不怕正文里冒出一行以「.」开头的字被当成结束符。
   */
  private static function message(string $from, string $to, string $subject, string $body, string $helo): string
  {
    $name = trim((string) env('SMTP_FROM_NAME', ''));
    if ($name === '') {
      $name = option_value('instance_name');
    }
    if ($name === '') {
      $name = '可类云';
    }

    $headers = [
      'Date: ' . date('r'),
      'From: ' . self::encodeHeader($name) . ' <' . $from . '>',
      'To: <' . $to . '>',
      'Subject: ' . self::encodeHeader($subject),
      'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $helo . '>',
      'MIME-Version: 1.0',
      'Content-Type: text/plain; charset=UTF-8',
      'Content-Transfer-Encoding: base64',
    ];

    return implode("\r\n", $headers) . "\r\n\r\n"
      . chunk_split(base64_encode($body), 76, "\r\n")
      . ".\r\n";
  }

  /** 中文显示名 / 标题编成 =?UTF-8?B?...?=，纯 ASCII 的原样用 */
  private static function encodeHeader(string $text): string
  {
    if ($text === '' || preg_match('/^[\x20-\x7e]*$/', $text)) {
      return $text;
    }

    return '=?UTF-8?B?' . base64_encode($text) . '?=';
  }

  /** 发一句，等它回指定的那几个状态码之一 */
  private static function command($fp, string $line, array $codes): void
  {
    if (@fwrite($fp, $line . "\r\n") === false) {
      throw new RuntimeException('SMTP 写入失败');
    }

    self::expect($fp, $codes);
  }

  /**
   * 读一句回话。多行回复（250-xxx 接着 250 xxx）要一路读到「三位数 + 空格」
   * 那行为止；最后那行的状态码不在 $codes 里就把服务器原话抛出去。
   */
  private static function expect($fp, array $codes): void
  {
    $lines = '';

    while (true) {
      $line = @fgets($fp, 1024);
      if ($line === false) {
        throw new RuntimeException('SMTP 连接中断');
      }

      $lines .= rtrim($line, "\r\n") . ' ';

      // 「250-」是中间行，「250 」/「250」是最后一行
      if (preg_match('/^(\d{3})([^-]|$)/', $line, $m)) {
        $code = (int) $m[1];
        if (!in_array($code, $codes, true)) {
          throw new RuntimeException('SMTP 返回 ' . trim($lines));
        }

        return;
      }
    }
  }
}
