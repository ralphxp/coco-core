<?php

namespace Codizium\CocoCore\Traits;

trait HasArtifact
{
    public function artifacts()
    {
        return $this->morphMany(\Codizium\CocoCore\Models\Artifiact::class, 'model');
    }

    public function getArtifact(string $name)
    {
        return $this->artifacts()->latest()->where('name', $name)->first();
    }

    public function addArtifact(array $data)
    {
        return $this->artifacts()->create($data);
    }

    public function deleteArtifact(string $artifactId, bool $force = false)
    {
        $artifact = $this->artifacts()->where('id', $artifactId)->first();

        if ($artifact) {
            if ($force) {
                return $artifact->forceDelete();
            } else {
                return $artifact->delete();
            }
        }

        return false;
    }

    public function getArtifactValue(string $name, $default = null)
    {
        $artifact = $this->getArtifact($name);
        return $artifact ? $artifact->value : $default;
    }

    public function setArtifactValue(string $name, $value, $description = null, $type = null, $metadata = null)
    {
        $artifact = $this->getArtifact($name);

        if ($artifact) {
            $artifact->value = $value;
            if ($description !== null) {
                $artifact->description = $description;
            }
            if ($type !== null) {
                $artifact->type = $type;
            }
            if (!empty($metadata)) {
                $artifact->metadata = $metadata;
            }
            $artifact->save();
        } else {
            $this->addArtifact([
                'name' => $name,
                'value' => $value,
                'description' => $description,
                'type' => $type,
                'metadata' => $metadata
            ]);
        }
    }

    public function hasArtifact(string $name): bool
    {
        return $this->artifacts()->where('name', $name)->exists();
    }

    public function clearArtifacts(): bool
    {
        return $this->artifacts()->delete();
    }

    public function clearArtifactsForce(): bool
    {
        return $this->artifacts()->forceDelete();
    }
}
