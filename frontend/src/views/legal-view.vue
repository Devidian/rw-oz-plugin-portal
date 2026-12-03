<script setup lang="ts">
import { RouterLink } from 'vue-router'
import ProjectSupport from '../components/project-support.vue'
import { language, t } from '../i18n'

defineProps<{ section: 'imprint' | 'privacy' }>()
const projectSupportEnabled = import.meta.env.VITE_PROJECT_SUPPORT_ENABLED?.trim() !== 'false'
</script>

<template>
  <article class="page legal-page">
    <h1>{{ t(section) }}</h1>
    <h2>{{ t(section === 'imprint' ? 'serviceProvider' : 'dataController') }}</h2>
    <address>
      Maik Laschober<br>
      Hebeckenkamp 49<br>
      45731 Waltrop<br>
      {{ language === 'de' ? 'Deutschland' : 'Germany' }}<br>
      <a v-if="section === 'imprint'" href="mailto:imprint@omega-zirkel.de">imprint@omega-zirkel.de</a>
      <a v-else href="mailto:privacy@omega-zirkel.de">privacy@omega-zirkel.de</a><br>
      <a href="tel:+4923095409842">+49 2309 5409842</a>
    </address>

    <template v-if="section === 'privacy'">
      <template v-if="language === 'de'">
        <h2>Hosting und Serverprotokolle</h2>
        <p>STRATO stellt das Portal bereit und verarbeitet bei Aufrufen technische Zugriffsdaten, darunter die IP-Adresse, den Zeitpunkt und den angeforderten Pfad. Die Verarbeitung dient der Auslieferung, dem sicheren Betrieb und der Abwehr von Angriffen. Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. STRATO gibt an, Besucher-IP-Adressen zur Angriffsabwehr höchstens sieben Tage zu speichern.</p>
        <h2>Sprache und Darstellung</h2>
        <p>Wenn du Sprache oder Darstellung umstellst, speichert das Portal die Auswahl ausschließlich im Browser. Sie steht auch beim nächsten Besuch zur Verfügung. Du kannst sie über die Website-Daten deines Browsers löschen.</p>
        <h2>GitHub-Dokumentation und Downloads</h2>
        <p>Der Portalserver ruft öffentliche Dokumentation und Release-Daten bei GitHub ab und speichert sie vorübergehend zwischen. Beim Laden eingebetteter GitHub-Bilder sowie beim Öffnen von GitHub-Links oder Downloads verbindet sich dein Browser direkt mit GitHub. Dabei erhält GitHub technische Zugriffsdaten wie deine IP-Adresse. Das Einbinden der Bilder dient der vollständigen Darstellung der öffentlichen Plugin-Dokumentation (Art. 6 Abs. 1 lit. f DSGVO). GitHub informiert über die eigene Verarbeitung und über Übermittlungen in die USA in seiner Datenschutzerklärung.</p>
        <h2>Kontakt und deine Rechte</h2>
        <p>Wenn du uns per E-Mail kontaktierst, verarbeiten wir deine Adresse und deine Nachricht zur Bearbeitung der Anfrage (Art. 6 Abs. 1 lit. f DSGVO). Wir löschen diese Daten, sobald sie für die Bearbeitung und gegebenenfalls für gesetzliche Aufbewahrungspflichten nicht mehr erforderlich sind.</p>
        <p>Du kannst im Rahmen der DSGVO Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung und gegebenenfalls Datenübertragbarkeit verlangen. Du kannst einer Verarbeitung auf Grundlage berechtigter Interessen aus Gründen widersprechen, die sich aus deiner besonderen Situation ergeben. Du kannst dich bei einer Datenschutzaufsichtsbehörde beschweren.</p>
      </template>
      <template v-else>
        <h2>Hosting and server logs</h2>
        <p>STRATO hosts the portal and processes technical access data when you visit, including your IP address, the time of access and the requested path. This data is used to serve the site, operate it securely and defend against attacks. The legal basis is Article 6(1)(f) GDPR. STRATO states that it stores visitor IP addresses for up to seven days to defend against attacks.</p>
        <h2>Language and appearance</h2>
        <p>When you change the language or appearance, the portal stores your selection only in your browser. The selection is available on future visits. You can remove it through your browser’s site data settings.</p>
        <h2>GitHub documentation and downloads</h2>
        <p>The portal server retrieves public documentation and release data from GitHub and temporarily caches it. Your browser connects directly to GitHub when it loads embedded GitHub images or when you open GitHub links or downloads. GitHub then receives technical access data such as your IP address. Embedded images are used to display the public plugin documentation in full (Article 6(1)(f) GDPR). GitHub describes its own processing and transfers to the United States in its privacy statement.</p>
        <h2>Contact and your rights</h2>
        <p>If you contact us by email, we process your address and message to handle your enquiry (Article 6(1)(f) GDPR). We delete that data once it is no longer needed to handle the enquiry or to meet any legal retention requirements.</p>
        <p>Under the GDPR, you may request access, rectification, erasure, restriction of processing and, where applicable, data portability. You may object to processing based on legitimate interests on grounds relating to your particular situation. You may lodge a complaint with a data protection supervisory authority.</p>
      </template>
      <ul>
        <li><a href="https://www.strato.de/faq/vertrag/fragen-zur-auftragsverarbeitungsvertrag-avv-und-der-neuen-eu-datenschutzgrundverordnung-dsgvo/">{{ language === 'de' ? 'STRATO zu Auftragsverarbeitung und Logfiles' : 'STRATO information on data processing and logs' }}</a></li>
        <li><a href="https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement">{{ language === 'de' ? 'Datenschutzerklärung von GitHub' : 'GitHub privacy statement' }}</a></li>
      </ul>
    </template>

    <RouterLink :to="{ name: section === 'imprint' ? 'privacy' : 'imprint' }">
      {{ t(section === 'imprint' ? 'privacy' : 'imprint') }}
    </RouterLink>
    <ProjectSupport v-if="section === 'imprint' && projectSupportEnabled" />
  </article>
</template>

<style scoped>
.legal-page address { font-style: normal; margin-bottom: 24px; }
.legal-page p, .legal-page li { max-width: 76ch; }
</style>
