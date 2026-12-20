import { ref, watch } from 'vue'
import type { ProjectSummary } from '../interfaces/project'

export type Language = 'de' | 'en'
const storageKey = 'oz-portal-language'

function savedLanguage(): Language {
  try {
    return localStorage.getItem(storageKey) === 'en' ? 'en' : 'de'
  } catch {
    return 'de'
  }
}

export const language = ref<Language>(savedLanguage())
document.documentElement.lang = language.value
watch(language, (value) => {
  document.documentElement.lang = value
  try {
    localStorage.setItem(storageKey, value)
  } catch {
    // The current session still retains the selected language.
  }
})

export function toggleLanguage() {
  language.value = language.value === 'de' ? 'en' : 'de'
}

const messages = {
  overview: ['Übersicht', 'Overview'],
  projects: ['Git-Plugin-Projekte', 'Git Plugin Projects'],
  developers: ['Für Entwickler', 'For Developers'],
  templateGuide: ['Maven-Vorlage', 'Maven Template'],
  ecosystemApis: ['APIs im OZ-Ökosystem', 'OZ Ecosystem APIs'],
  optionalOz: ['Optionale OZ-Integration', 'Optional OZ Integration'],
  automaticUpdates: ['Automatische Plugin-Updates', 'Automatic Plugin Updates'],
  loadingProjects: ['Projekte werden geladen …', 'Loading projects …'],
  projectsFailed: ['Projekte konnten nicht geladen werden.', 'Could not load projects.'],
  retry: ['Erneut versuchen', 'Try again'],
  noProjects: ['Noch keine Projekte verfügbar.', 'No projects are available yet.'],
  example: ['Beispiel', 'Example'],
  skip: ['Zum Inhalt springen', 'Skip to content'],
  openMenu: ['Menü öffnen', 'Open menu'],
  closeMenu: ['Menü schließen', 'Close menu'],
  navigation: ['Hauptnavigation', 'Main navigation'],
  gettingStarted: ['Erste Schritte', 'Getting Started'],
  infrastructure: ['Infrastruktur', 'Infrastructure'],
  pluginInstallation: ['Plugins installieren', 'Plugin Installation'],
  pluginUpdates: ['Plugins aktualisieren', 'Plugin Updates'],
  dockerGameServer: ['Docker-Spielserver', 'Docker Game Server'],
  mapRendering: ['Kartenrenderer', 'Map Rendering Service'],
  risingWorldManager: ['Rising World Manager', 'Rising World Manager'],
  selfHostedManager: ['Manager selbst hosten', 'Self-hosted Manager'],
  stargateNetwork: ['Stargate-Netzwerk', 'Stargate Network'],
  globalIntercomRelay: ['Global Intercom Relay (GIRS)', 'Global Intercom Relay (GIRS)'],
  guideTopics: ['Themen in diesem Bereich', 'Topics in this section'],
  expandSection: ['Abschnitt öffnen', 'Expand section'],
  collapseSection: ['Abschnitt schließen', 'Collapse section'],
  relatedGuides: ['Weiterführende Leitfäden', 'Related guides'],
  legalNavigation: ['Rechtliche Informationen', 'Legal information'],
  imprint: ['Impressum', 'Imprint'],
  projectSupportTitle: ['Projektunterstützung', 'Project support'],
  projectSupportFunding: ['Sämtliche Projekte des Omega-Zirkel-Ökosystems entstehen im Rahmen meines privaten Hobbys. Die Entwicklung, der Betrieb der Infrastruktur sowie die anfallenden Serverkosten werden vollständig von mir selbst finanziert.', 'All projects in the Omega-Zirkel ecosystem are part of my personal hobby. I cover all development, infrastructure and server costs myself.'],
  projectSupportAccess: ['Ich stelle meine Arbeit gerne der Community zur Verfügung und erwarte dafür keinerlei finanzielle Gegenleistung. Alle angebotenen Funktionen und Projekte sollen unabhängig von einer finanziellen Unterstützung gleichermaßen zugänglich bleiben.', 'I’m happy to share my work with the community and expect nothing in return financially. All features and projects should remain equally accessible whether or not you choose to contribute.'],
  projectSupportCommunity: ['In der Vergangenheit sind jedoch immer wieder Mitglieder der Community auf mich zugekommen und haben gefragt, ob sie meine Arbeit auch finanziell unterstützen können. Diese Möglichkeit möchte ich niemandem verwehren.', 'Over time, members of the community have asked whether they can also support my work financially. I’d like to leave that option open to anyone who wants it.'],
  projectSupportShowDetails: ['Wenn du trotz allem unbedingt einen kleinen freiwilligen Beitrag leisten möchtest, kannst du diesen Satz anklicken.', 'If you would still like to make a small voluntary contribution, you can click this sentence.'],
  projectSupportVoluntary: ['Vielen Dank für deine Bereitschaft, meine Projekte zu unterstützen! Bitte bedenke, dass eine finanzielle Unterstützung weder notwendig noch erwartet wird und damit keinerlei Ansprüche, Vorteile oder Gegenleistungen verbunden sind.', 'Thank you for considering supporting my projects! Please keep in mind that financial support is neither necessary nor expected, and it comes with no entitlements, benefits or anything in return.'],
  projectSupportShowPayment: ['Wenn du meine Arbeit dennoch freiwillig unterstützen möchtest, klicke auch diesen Satz an.', 'If you would still like to support my work voluntarily, click this sentence as well.'],
  projectSupportPayPal: ['Über PayPal unterstützen', 'Support via PayPal'],
  projectSupportRedirect: ['Du wirst zu PayPal weitergeleitet. Die Höhe deines Beitrags bestimmst du selbst.', 'You’ll be taken to PayPal, where you can choose how much to contribute.'],
  privacy: ['Datenschutzerklärung', 'Privacy policy'],
  serviceProvider: ['Anbieter des OZ Plugin Portals', 'OZ Plugin Portal provider'],
  dataController: ['Verantwortlicher', 'Data controller'],
  intro: ['Entdecke Plugins und ihre Dokumentation für deinen Rising-World-Server.', 'Explore plugins and their documentation for your Rising World server.'],
  catalogIntro: ['Alle verfügbaren Plugins im Überblick.', 'Browse the available plugins.'],
  search: ['Projekte suchen', 'Search projects'],
  listFailed: ['Die Projektliste ist derzeit nicht verfügbar.', 'The project list is currently unavailable.'],
  noResults: ['Keine Projekte für diese Suche gefunden.', 'No projects match your search.'],
  noSummary: ['Keine Beschreibung verfügbar.', 'No description available.'],
  openProject: ['Projekt öffnen', 'Open project'],
  allProjects: ['← Alle Projekte', '← All projects'],
  loadingProject: ['Projekt wird geladen …', 'Loading project …'],
  projectMissing: ['Projekt nicht gefunden', 'Project not found'],
  projectNotInCatalog: ['Dieses Projekt ist nicht im Katalog vorhanden.', 'This project is not in the catalog.'],
  projectUnavailable: ['Projekt nicht verfügbar', 'Project unavailable'],
  projectFailed: ['Die Projektdaten konnten nicht geladen werden.', 'Could not load project data.'],
  project: ['Projekt', 'Project'],
  projectInfo: ['Projektinformationen', 'Project information'],
  category: ['Kategorie', 'Category'],
  cached: ['Gespeicherter Stand', 'Cached data'],
  retrieved: ['Abgerufen', 'Retrieved'],
  loadingDocument: ['Dokument wird geladen …', 'Loading document …'],
  documentFailed: ['Das Dokument konnte nicht geladen werden.', 'Could not load the document.'],
  documentMissing: ['Für diesen Bereich ist kein Dokument vorhanden.', 'No document is available for this section.'],
  installGuideMissing: ['Das Repository enthält keine separate Installationsdatei.', 'The repository has no separate installation document.'],
  installReadme: ['README des Projekts anzeigen', 'View the project README'],
  readmeFallback: ['Die Übersicht zeigt das README des Projekts.', 'The overview displays the project README.'],
  githubSource: ['Quelldatei auf GitHub', 'Source file on GitHub'],
  downloads: ['Releases und Downloads', 'Releases and downloads'],
  unspecified: ['Nicht angegeben', 'Not specified'],
  githubRepo: ['Auf GitHub öffnen', 'Open on GitHub'],
  stableRelease: ['Stabiles Release', 'Stable release'],
  game: ['Spiel', 'Game'],
  gameVersions: ['Spielversionen', 'Game versions'],
  javaVersions: ['Java-Versionen', 'Java versions'],
  dependencies: ['Abhängigkeiten', 'Dependencies'],
  noDependencies: ['Keine angegeben.', 'None specified.'],
  required: ['Erforderlich', 'Required'],
  optional: ['Optional', 'Optional'],
  noVersion: ['Version nicht angegeben', 'Version not specified'],
  outsideCatalog: ['Nicht im Katalog', 'Not in catalog'],
  pageMissing: ['Seite nicht gefunden', 'Page not found'],
  pageUnavailable: ['Die angeforderte Seite ist nicht verfügbar.', 'The requested page is unavailable.'],
  backHome: ['Zur Übersicht', 'Back to overview'],
  historyReset: ['Die Ergebnisliste wurde aktualisiert und beginnt wieder auf Seite 1.', 'The results changed and were reloaded from page 1.'],
  loadingData: ['Daten werden geladen …', 'Loading data …'],
  dataFailed: ['Die Daten konnten nicht geladen werden. Bitte später erneut versuchen.', 'Could not load the data. Please try again later.'],
  noReleases: ['Keine veröffentlichten Releases vorhanden.', 'No published releases available.'],
  noPatchNotes: ['Keine veröffentlichten Patch Notes vorhanden.', 'No published patch notes available.'],
  prerelease: ['Vorabversion', 'Pre-release'],
  noReleaseNotes: ['Keine Release Notes angegeben.', 'No release notes provided.'],
  noDownloadLink: ['Download-Link nicht verfügbar', 'Download link unavailable'],
  noAssets: ['Keine Download-Dateien veröffentlicht.', 'No downloadable files published.'],
  since: ['seit', 'since'],
  continued: ['Fortsetzung der vorherigen Seite.', 'Continued from the previous page.'],
  boundaryUnavailable: ['Die Release-Grenze konnte nicht ermittelt werden.', 'The release boundary could not be determined.'],
  commitsIncomplete: ['Die Commit-Liste ist unvollständig.', 'The commit list is incomplete.'],
  noCommits: ['Keine Commits für diese Release-Grenze.', 'No commits for this release boundary.'],
  continues: ['Fortsetzung auf der nächsten Seite.', 'Continued on the next page.'],
  historyIncomplete: ['Die verfügbare Historie ist unvollständig.', 'The available history is incomplete.'],
  loadMore: ['Mehr laden', 'Load more'],
  installSteps: ['Allgemeine Installation', 'General installation'],
  install1: ['Lade das veröffentlichte Plugin-Paket des gewünschten Releases von GitHub herunter.', 'Download the published plugin package for the desired release from GitHub.'],
  install2: ['Kopiere den entpackten Pluginordner nach Plugins/ im Serververzeichnis. Liegen JAR und Begleitdateien direkt im Archiv, erstelle dort einen eigenen Pluginordner und lasse die Dateien und Unterordner zusammen.', 'Copy the extracted plugin folder to the server Plugins/ directory. If the archive contains the JAR and supporting files at its top level, create a plugin folder there and keep those files and subdirectories together.'],
  install3: ['Installiere erforderliche Abhängigkeiten aus deren Releases gemäß der jeweiligen Dokumentation.', 'Install required dependencies from their releases as described in their documentation.'],
  install4: ['Starte den Server neu oder lade Plugins entsprechend deiner Serverkonfiguration neu und prüfe die Startprotokolle.', 'Restart the server or reload plugins according to your server setup, then check the startup logs.'],
  themeSystem: ['Darstellung: System. Wechseln zu Hell', 'Theme: system. Switch to light'],
  themeLight: ['Darstellung: Hell. Wechseln zu Dunkel', 'Theme: light. Switch to dark'],
  themeDark: ['Darstellung: Dunkel. Wechseln zu System', 'Theme: dark. Switch to system'],
  switchLanguage: ['Switch language to English', 'Sprache auf Deutsch umstellen'],
} as const

export type MessageKey = keyof typeof messages
export function t(key: MessageKey): string {
  return messages[key][language.value === 'de' ? 0 : 1]
}
export function locale(): string {
  return language.value === 'de' ? 'de-DE' : 'en-GB'
}

export function projectSummary(project?: ProjectSummary | null): string | null {
  return (language.value === 'en' ? project?.summaryEn : null) || project?.summary || null
}
