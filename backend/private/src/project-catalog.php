<?php

class ProjectCatalog
{
    private $projects;

    public function __construct($projects)
    {
        if (!is_array($projects)) {
            throw new RuntimeException('Invalid project catalog');
        }

        $this->projects = array();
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
                || !is_bool($project['example'])
                || isset($this->projects[$project['slug']])) {
                throw new RuntimeException('Invalid project catalog');
            }

            // Only return the explicitly defined public fields.
            $this->projects[$project['slug']] = array(
                'slug' => $project['slug'],
                'displayName' => $project['displayName'],
                'summary' => $project['summary'],
                'example' => $project['example'],
            );
        }
    }

    public function all()
    {
        return array_values($this->projects);
    }

    public function find($slug)
    {
        return isset($this->projects[$slug]) ? $this->projects[$slug] : null;
    }
}
