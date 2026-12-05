<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const errorMessage = ref('')

async function submit() {
  errorMessage.value = ''
  try {
    await auth.login({ email: email.value, password: password.value })
    await router.replace(typeof route.query.redirect === 'string' ? route.query.redirect : '/')
  } catch (error) {
    errorMessage.value = error.message || 'Sign in failed. Please try again.'
  }
}
</script>

<template>
  <main class="login-page">
    <section class="login-aside">
      <RouterLink class="brand brand-light" to="/login"><span class="brand-mark">O</span><span>orderly<span class="brand-dot">.</span></span></RouterLink>
      <div class="login-story"><div class="eyebrow light-eyebrow"><span></span> ORDER MANAGEMENT, MADE CLEAR</div><h1>Bring every order<br />into <em>focus.</em></h1><p>A calmer way to manage customers, products and the work that connects them.</p><div class="story-decoration"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="orbit-core">O</div><span class="orbit-dot dot-one"></span><span class="orbit-dot dot-two"></span></div></div>
      <div class="aside-footer">A LITTLE MORE ORDER IN YOUR DAY <span>✦</span></div>
    </section>
    <section class="login-main">
      <div class="login-form-wrap"><div class="eyebrow"><span></span> YOUR WORKSPACE AWAITS</div><h2>Welcome back</h2><p class="login-subtitle">Sign in to continue to your workspace.</p>
        <form class="login-form" @submit.prevent="submit">
          <label for="email">Email address</label><input id="email" v-model.trim="email" type="email" autocomplete="username" placeholder="you@company.com" required />
          <div class="password-label"><label for="password">Password</label></div><input id="password" v-model="password" type="password" autocomplete="current-password" placeholder="Enter your password" required />
          <div v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</div>
          <button class="primary-button login-submit" type="submit" :disabled="auth.isLoading"><span>{{ auth.isLoading ? 'Signing in…' : 'Sign in to workspace' }}</span><span class="button-arrow">→</span></button>
        </form><div class="login-secure"><span>⌑</span> Secure access to your organization</div>
      </div>
      <div class="login-copyright">© {{ new Date().getFullYear() }} Orderly <span>·</span> Built for teams that get things done</div>
    </section>
  </main>
</template>
