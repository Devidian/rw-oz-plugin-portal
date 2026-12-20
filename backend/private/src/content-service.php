<?php

class InvalidMetadata extends RuntimeException
{
}

class ContentService
{
    private $client;
    private $catalog;

    public function __construct($client, $catalog)
    {
        $this->client = $client;
        $this->catalog = $catalog;
    }

    public function document($slug, $type)
    {
        $repository = $this->catalog->repository($slug);
        $path = $this->catalog->path($slug, $type);
        $sourceType = $type;
        $markdown = null;
        $sha = null;
        if ($repository !== null) {
            $sha = $this->client->resolve($repository);
            $markdown = $this->client->file($repository, $sha, $path);
            if ($markdown === null && $type === 'overview') {
                $path = $this->catalog->path($slug, 'readme');
                $sourceType = 'readme';
                $markdown = $this->client->file($repository, $sha, $path);
            }
        }
        if ($markdown === null) {
            return array(
                'requestedType' => $type, 'sourceType' => null, 'state' => 'missing',
                'markdown' => null, 'sourceUrl' => null, 'sourcePath' => null, 'ref' => null,
            );
        }
        $urlPath = implode('/', array_map('rawurlencode', explode('/', $path)));
        return array(
            'requestedType' => $type, 'sourceType' => $sourceType, 'state' => 'available',
            'markdown' => $markdown,
            'sourceUrl' => 'https://github.com/' . $repository . '/blob/' . $sha . '/' . $urlPath,
            'sourcePath' => $path, 'ref' => $sha,
        );
    }

    private function optionalString($object, $key)
    {
        if (!property_exists($object, $key) || $object->$key === null) {
            return null;
        }
        if (!is_string($object->$key) || strlen($object->$key) > 2048) {
            throw new InvalidMetadata('Invalid metadata');
        }
        return $object->$key;
    }

    private function optionalStringArray($object, $key)
    {
        if (!property_exists($object, $key) || $object->$key === null) {
            return null;
        }
        if (!is_array($object->$key) || count($object->$key) > 100) {
            throw new InvalidMetadata('Invalid metadata');
        }
        foreach ($object->$key as $item) {
            if (!is_string($item) || strlen($item) > 2048) {
                throw new InvalidMetadata('Invalid metadata');
            }
        }
        return $object->$key;
    }

    public function project($slug)
    {
        $project = $this->catalog->find($slug);
        $project += array(
            'repositoryUrl' => null, 'status' => null, 'category' => null,
            'compatibility' => null, 'dependencies' => null, 'latestStableRelease' => null,
        );
        $repository = $this->catalog->repository($slug);
        if ($repository === null) {
            return $project;
        }
        $project['repositoryUrl'] = 'https://github.com/' . $repository;
        $revision = $this->client->resolveProject($repository);
        $project['hasIssues'] = $revision['hasIssues'];
        $project['hasDiscussions'] = $revision['hasDiscussions'];
        $sha = $revision['sha'];
        $content = $this->client->file($repository, $sha, $this->catalog->path($slug, 'metadata'));
        if ($content === null) {
            return $project;
        }
        try {
            return $this->applyMetadata($project, json_decode($content));
        } catch (InvalidMetadata $error) {
            error_log('Portal API: invalid project metadata');
            return $project;
        }
    }

    private function applyMetadata($project, $metadata)
    {
        if (!is_object($metadata) || !isset($metadata->schemaVersion) || $metadata->schemaVersion !== 1) {
            throw new InvalidMetadata('Invalid metadata schema');
        }
        $metadataDisplayName = $this->optionalString($metadata, 'displayName');
        if ($metadataDisplayName !== null && trim($metadataDisplayName) === '') {
            throw new InvalidMetadata('Invalid metadata display name');
        }
        $metadataSummary = $this->optionalString($metadata, 'summary');
        if ($project['summary'] === null) {
            $project['summary'] = $metadataSummary;
        }
        $project['status'] = $this->optionalString($metadata, 'status');
        $project['category'] = $this->optionalString($metadata, 'category');
        if (property_exists($metadata, 'compatibility') && $metadata->compatibility !== null) {
            if (!is_object($metadata->compatibility)) {
                throw new InvalidMetadata('Invalid metadata compatibility');
            }
            $compatibility = $metadata->compatibility;
            $project['compatibility'] = array(
                'game' => $this->optionalString($compatibility, 'game'),
                'gameVersions' => $this->optionalStringArray($compatibility, 'gameVersions'),
                'javaVersions' => $this->optionalStringArray($compatibility, 'javaVersions'),
            );
        }
        if (property_exists($metadata, 'dependencies') && $metadata->dependencies !== null) {
            if (!is_array($metadata->dependencies) || count($metadata->dependencies) > 100) {
                throw new InvalidMetadata('Invalid metadata dependencies');
            }
            $project['dependencies'] = array();
            foreach ($metadata->dependencies as $dependency) {
                if (!is_object($dependency) || !isset($dependency->project, $dependency->required)
                    || !is_string($dependency->project) || strlen($dependency->project) > 64
                    || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $dependency->project)
                    || !is_bool($dependency->required)) {
                    throw new InvalidMetadata('Invalid metadata dependency');
                }
                $project['dependencies'][] = array(
                    'project' => $dependency->project,
                    'versionConstraint' => $this->optionalString($dependency, 'versionConstraint'),
                    'required' => $dependency->required,
                    'resolved' => $this->catalog->find($dependency->project) !== null,
                );
            }
        }
        return $project;
    }
}
