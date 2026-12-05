<script setup>
defineProps({ label: { type: String, required: true }, value: { type: [String, Number], default: '—' }, hint: { type: String, default: '' }, icon: { type: String, default: '•' }, tone: { type: String, default: 'violet' } })
</script>

<template>
  <article class="metric-card">
    <div class="metric-top"><span class="metric-label">{{ label }}</span><span class="metric-icon" :class="`tone-${tone}`">{{ icon }}</span></div>
    <div class="metric-value">{{ value }}</div>
    <div class="metric-hint">{{ hint }}</div>
  </article>
</template>
