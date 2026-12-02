<?php

class ProjectCatalog
{
    private $projects;
    private $repositories;
    private $paths;

    public function __construct($projects)
    {
        if (!is_array($projects)) {
            throw new RuntimeException('Invalid project catalog');
        }

        $this->projects = array();
        $this->repositories = array();
        $this->paths = array();
        $defaultPaths = array(
            'overview' => 'docs/overview.md',
            'installation' => 'docs/installation.md',
            'readme' => 'README.md',
            'metadata' => 'oz-plugin.json',
        );
        foreach ($projects as $project) {
            if (!is_array($project)
                || !isset($project['slug'], $project['displayName'], $project['example'])
                || !is_string($project['slug'])
                || strlen($project['slug']) > 64
                || !preg_match('/\\A[a-z0-9]+(?:-[a-z0-9]+)*\\z/D', $project['slug'])
                || !is_string($project['displayName'])
                || trim($project['displayName']) === ''
                || !array_key_exists('summary', $project)
                || (!is_string($project['summary']) && $project['summary'] !== null)
                || (array_key_exists('summaryEn', $project)
                    && (!is_string($project['summaryEn']) || trim($project['summaryEn']) === ''))
                || !is_bool($project['example'])
                || isset($this->projects[$project['slug']])) {
                throw new RuntimeException('Invalid project catalog');
            }

            if (isset($project['repository'])) {
                if (!is_string($project['repository'])
                    || strlen($project['repository']) > 140
                    || !preg_match('/\A[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})\/[A-Za-z0-9_.-]{1,100}\z/D', $project['repository'])
                    || substr($project['repository'], -2) === '/.'
                    || substr($project['repository'], -3) === '/..') {
                    throw new RuntimeException('Invalid project repository');
                }
                $this->repositories[$project['slug']] = $project['repository'];
            }

            $paths = array();
            if (array_key_exists('paths', $project)) {
                if (!is_array($project['paths'])) {
                    throw new RuntimeException('Invalid project paths');
                }
                foreach ($project['paths'] as $key => $path) {
                    if (!array_key_exists($key, $defaultPaths) || !is_string($path)
                        || $path === '' || strlen($path) > 512 || !preg_match('//u', $path)
                        || preg_match('/[\x00-\x1f\x7f]/', $path)
                        || strpbrk($path, "?#%\\") !== false) {
                        throw new RuntimeException('Invalid project path');
                    }
                    foreach (explode('/', $path) as $segment) {
                        if ($segment === '' || $segment === '.' || $segment === '..' || strlen($segment) > 255) {
                            throw new RuntimeException('Invalid project path');
                        }
                    }
                    $paths[$key] = $path;
                }
            }
            $this->paths[$project['slug']] = $paths + $defaultPaths;

            // Only return the explicitly defined public fields.
            $this->projects[$project['slug']] = array(
                'slug' => $project['slug'],
                'displayName' => $project['displayName'],
                'summary' => $project['summary'],
                'example' => $project['example'],
            );
            if (isset($project['summaryEn'])) {
                $this->projects[$project['slug']]['summaryEn'] = $project['summaryEn'];
            }
        }
    }

    public function all()
    {
        return array_values($this->projects);
    }

    public function repository($slug)
    {
        return isset($this->repositories[$slug]) ? $this->repositories[$slug] : null;
    }

    public function path($slug, $type)
    {
        return $this->paths[$slug][$type];
    }

    public function find($slug)
    {
        return isset($this->projects[$slug]) ? $this->projects[$slug] : null;
    }
}
