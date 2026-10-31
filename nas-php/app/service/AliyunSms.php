<?php

namespace app\service;

use RuntimeException;

/**
 * 登录验证码用的阿里云短信客户端。
 *
 * 没引官方 SDK：这里只要「按 RPC 签名规则发一个 SendSms」，一个类就够了。
 * 发信参数全在 .env：
 *   ALIYUN_SMS_ACCESS_KEY_ID       AccessKey ID，空着就是没配，send() 直接抛
 *   ALIYUN_SMS_ACCESS_KEY_SECRET   AccessKey Secret
 *   ALIYUN_SMS_SIGN_NAME           审核通过的短信签名内容，不要带【】
 *   ALIYUN_SMS_TEMPLATE_CODE       模板 CODE，例如 SMS_123456789
 *   ALIYUN_SMS_REGION_ID           地域，默认 cn-hangzhou
 *
 * 模板变量固定按 ${code} 传，值就是验证码；模板里请只留这一个变量。
 *
 * 出错一律抛 RuntimeException，由调用方决定怎么跟用户说、记不记日志。
 */
class AliyunSms
{
  /** 阿里云短信的固定接入点 */
  private const ENDPOINT = 'https://dysmsapi.aliyuncs.com/';

  /** 连接、整个请求的超时，秒 */
  private const TIMEOUT = 15;

  /** 必填项配没配。配了才值得去走发短信流程 */
  public static function configured(): bool
  {
    foreach (['ALIYUN_SMS_ACCESS_KEY_ID', 'ALIYUN_SMS_ACCESS_KEY_SECRET', 'ALIYUN_SMS_SIGN_NAME', 'ALIYUN_SMS_TEMPLATE_CODE'] as $key) {
      if (trim((string) env($key, '')) === '') {
        return false;
      }
    }

    return true;
  }

  /**
   * 给某个手机号发一条验证码短信。失败抛 RuntimeException，消息里带着
   * 阿里云返回的 Code / Message，方便 trace 到日志里查；别直接摊给用户看。
   */
  public static function send(string $mobile, string $code): void
  {
    // 号码白名单也放在发这一层兜底：调用方漏查也发不出去，钱花不到名单外的号上
    if (!is_allowed_login_mobile($mobile)) {
      throw new RuntimeException('该手机号不在验证码白名单内');
    }

    if (!self::configured()) {
      throw new RuntimeException('阿里云短信未配置');
    }

    $region = trim((string) env('ALIYUN_SMS_REGION_ID', ''));
    if ($region === '') {
      $region = 'cn-hangzhou';
    }

    $params = [
      'AccessKeyId'      => trim((string) env('ALIYUN_SMS_ACCESS_KEY_ID', '')),
      'Action'           => 'SendSms',
      'Format'           => 'JSON',
      'PhoneNumbers'     => $mobile,
      'RegionId'         => $region,
      'SignName'         => trim((string) env('ALIYUN_SMS_SIGN_NAME', '')),
      'SignatureMethod'  => 'HMAC-SHA1',
      'SignatureNonce'   => bin2hex(random_bytes(16)),
      'SignatureVersion' => '1.0',
      'TemplateCode'     => trim((string) env('ALIYUN_SMS_TEMPLATE_CODE', '')),
      'TemplateParam'    => json_encode(['code' => $code], JSON_UNESCAPED_UNICODE),
      // 必须是 UTC 时间，阿里云不认本地时区
      'Timestamp'        => gmdate('Y-m-d\TH:i:s\Z'),
      'Version'          => '2017-05-25',
    ];

    // 签名要求参数按名字排序后再拼
    ksort($params);

    $pairs = [];
    foreach ($params as $key => $value) {
      $pairs[] = self::encode((string) $key) . '=' . self::encode((string) $value);
    }
    $query = implode('&', $pairs);

    // stringToSign = GET & 编码后的 "/" & 编码后的参数串
    $stringToSign = 'GET&' . self::encode('/') . '&' . self::encode($query);

    $signature = base64_encode(
      hash_hmac('sha1', $stringToSign, trim((string) env('ALIYUN_SMS_ACCESS_KEY_SECRET', '')) . '&', true)
    );

    $url = self::ENDPOINT . '?Signature=' . self::encode($signature) . '&' . $query;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
      CURLOPT_TIMEOUT        => self::TIMEOUT,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $body   = curl_exec($ch);
    $error  = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($body === false) {
      throw new RuntimeException('短信接口请求失败：' . ($error !== '' ? $error : '未知错误'));
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
      throw new RuntimeException('短信接口返回无法解析（HTTP ' . $status . '）：' . substr($body, 0, 200));
    }

    // 只有 Code=OK 算发出去；其余（欠费、模板不对、号码格式等）都带原话
    if (($json['Code'] ?? '') !== 'OK') {
      throw new RuntimeException('短信接口返回 ' . ($json['Code'] ?? '') . '：' . ($json['Message'] ?? ''));
    }
  }

  /** RFC 3986 编码：空格是 %20、星号是 %2A，百分号后大写十六进制 */
  private static function encode(string $value): string
  {
    return rawurlencode($value);
  }
}
