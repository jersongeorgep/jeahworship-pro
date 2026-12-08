<script setup>
import { RouterView } from 'vue-router';
import ThreeBackground from '../components/ThreeBackground.vue';
import { useThemeStore } from '../stores/theme';

const theme = useThemeStore();
</script>

<template>
    <div class="auth-shell">
        <section class="auth-visual">
            <ThreeBackground :particles="850" :globe="true" class="visual-layer" />

            <div class="visual-content">
                <div class="auth-brand">
                    <img src="/images/logo-white.png?v=2" alt="JeahWorship" class="auth-logo" />
                </div>
            </div>

            <div class="visual-content">
                <blockquote class="auth-verse">
                    “And they sang a new song before the throne… No one could learn the song except the
                    144,000 who had been redeemed from the earth.”
                    <cite>Revelation 14:3-4</cite>
                </blockquote>

                <div class="auth-store-badges">
                    <span class="store-badge"><i class="pi pi-mobile" /> App Store</span>
                    <span class="store-badge"><i class="pi pi-android" /> Google Play</span>
                </div>
            </div>

            <div class="visual-content small" style="color: #7f96b8">
                © {{ new Date().getFullYear() }} JeahTech · Admin control centre
            </div>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <div class="row" style="justify-content: space-between; margin-bottom: 18px">
                    <img src="/images/logo-color.png" alt="JeahWorship" class="auth-card-logo" />
                    <button
                        class="icon-btn"
                        type="button"
                        :aria-label="theme.dark ? 'Light mode' : 'Dark mode'"
                        @click="theme.toggle()"
                    >
                        <i :class="theme.dark ? 'pi pi-sun' : 'pi pi-moon'" />
                    </button>
                </div>

                <RouterView />
            </div>
        </section>
    </div>
</template>

<style scoped>
.auth-visual {
    gap: 34px;
}
.visual-layer {
    position: absolute;
    inset: 0;
}
.auth-brand .small {
    letter-spacing: 0.14em;
}
</style>
