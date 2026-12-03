<script setup lang="ts">
import { ref } from 'vue'
import Button from 'primevue/button'
import { t } from '../i18n'

const detailsVisible = ref(false)
const paymentVisible = ref(false)
</script>

<template>
  <section class="project-support" aria-labelledby="project-support-title">
    <h2 id="project-support-title">{{ t('projectSupportTitle') }}</h2>
    <p>{{ t('projectSupportFunding') }}</p>
    <p>{{ t('projectSupportAccess') }}</p>
    <p>{{ t('projectSupportCommunity') }}</p>
    <p>
      <button
        class="disclosure"
        type="button"
        :aria-expanded="detailsVisible"
        aria-controls="project-support-details"
        @click="detailsVisible = true"
      >
        {{ t('projectSupportShowDetails') }}
      </button>
    </p>
    <div id="project-support-details">
      <template v-if="detailsVisible">
        <p>{{ t('projectSupportVoluntary') }}</p>
        <p>
          <button
            class="disclosure"
            type="button"
            :aria-expanded="paymentVisible"
            aria-controls="project-support-payment"
            @click="paymentVisible = true"
          >
            {{ t('projectSupportShowPayment') }}
          </button>
        </p>
        <div id="project-support-payment">
          <template v-if="paymentVisible">
            <Button v-slot="{ class: buttonClass }" as-child severity="secondary" outlined>
              <a
                :class="buttonClass"
                href="https://www.paypal.com/paypalme/devidian"
                target="_blank"
                rel="noopener noreferrer"
                referrerpolicy="no-referrer"
              >
                {{ t('projectSupportPayPal') }}
              </a>
            </Button>
            <p>{{ t('projectSupportRedirect') }}</p>
          </template>
        </div>
      </template>
    </div>
  </section>
</template>

<style scoped>
.project-support {
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid var(--p-content-border-color);
}
.project-support p { max-width: 76ch; }
.project-support a { text-decoration: none; }
.disclosure {
  all: unset;
  cursor: text;
}
.disclosure:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 3px;
}
</style>
