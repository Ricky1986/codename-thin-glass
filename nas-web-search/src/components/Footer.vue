<template>
  <div class="footer">
    <div>Version: 0.4</div>
    <div>
      <a href="mailto:9428658@qq.com">联系站长</a>
    </div>

  </div>

</template>

<style scoped>
.footer {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 6px 18px;
  font-size: 13px;
  line-height: 20px;
  color: var(--text-faint);
}

.footer,
.footer a {
  color: var(--text-faint);
}

.footer a {
  transition: color 0.18s var(--ease);
}

.footer a:hover {
  color: var(--accent);
}
</style>