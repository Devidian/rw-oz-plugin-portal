import type { MessageKey } from '../i18n'

export const guideGroups = {
  gettingStarted: { title: 'gettingStarted', path: '/guides' },
  infrastructure: { title: 'infrastructure', path: '/infrastructure' },
  developers: { title: 'developers', path: '/developers' },
} as const

export type GuideGroup = keyof typeof guideGroups

type Guide = { title: MessageKey, path: string, group: GuideGroup, parent?: string }

export const guides = {
  'maven-template': { title: 'templateGuide', path: '/developers/maven-template', group: 'developers' },
  'ecosystem-apis': { title: 'ecosystemApis', path: '/developers/ecosystem-apis', group: 'developers' },
  'optional-oz': { title: 'optionalOz', path: '/developers/optional-oz', group: 'developers' },
  'automatic-updates': { title: 'automaticUpdates', path: '/developers/automatic-updates', group: 'developers' },
  'plugin-installation': { title: 'pluginInstallation', path: '/guides/plugin-installation', group: 'gettingStarted' },
  'plugin-updates': { title: 'pluginUpdates', path: '/guides/plugin-updates', group: 'gettingStarted' },
  'docker-game-server': { title: 'dockerGameServer', path: '/infrastructure/docker-game-server', group: 'infrastructure' },
  'map-rendering': { title: 'mapRendering', path: '/infrastructure/map-rendering', group: 'infrastructure' },
  'rising-world-manager': { title: 'risingWorldManager', path: '/infrastructure/rising-world-manager', group: 'infrastructure' },
  'self-hosted-manager': { title: 'selfHostedManager', path: '/infrastructure/rising-world-manager/self-hosted', group: 'infrastructure', parent: 'rising-world-manager' },
  'stargate-network': { title: 'stargateNetwork', path: '/infrastructure/stargate-network', group: 'infrastructure' },
  'global-intercom-relay': { title: 'globalIntercomRelay', path: '/infrastructure/global-intercom-relay', group: 'infrastructure' },
} satisfies Record<string, Guide>

export type GuideId = keyof typeof guides
export const guideIds = Object.keys(guides) as GuideId[]
export const guideGroupIds = Object.keys(guideGroups) as GuideGroup[]

export function guidesInGroup(group: GuideGroup) {
  const entries = guideIds.map(id => ({ id, ...guides[id] as Guide })).filter(guide => guide.group === group)
  return entries.filter(guide => !guide.parent).map(guide => ({
    ...guide,
    children: entries.filter(child => child.parent === guide.id),
  }))
}

export const relatedGuides: Partial<Record<string, GuideId[]>> = {
  'oz-tools': ['plugin-installation', 'plugin-updates', 'docker-game-server', 'rising-world-manager', 'self-hosted-manager'],
  'oz-admin-utils': ['map-rendering'],
  'oz-stargate': ['stargate-network'],
  'oz-global-intercom': ['global-intercom-relay'],
}
