<?php 
namespace Codizium\CocoCore\Traits;

trait HasFeatures
{
    public function features()
    {
        return $this->morphMany(\Codizium\CocoCore\Models\Feature::class, 'model');
    }

    public function getFeatures()
    {
        return $this->features()->latest()->get();
    }

    public function getFeature(string $name)
    {
        return $this->features()->latest()->where('name', $name)->first();
    }

    public function addFeature(array $data)
    {
        return $this->features()->firstOrCreate($data);
    }

    public function deleteFeature(string $featureId, bool $force = false)
    {
        $feature = $this->features()->where('id', $featureId)->first();

        if ($feature) {
            if ($force) {
                return $feature->forceDelete();
            } else {
                return $feature->delete();
            }
        }

        return false;
    }

    public function getFeatureValue(string $name, $default = null)
    {
        $feature = $this->getFeature($name);
        return $feature ? $feature->value : $default;
    }

    public function setFeatureValue(string $name, $value, $description = null, $type = null, $metadata = null)
    {
        $feature = $this->getFeature($name);

        if ($feature) {
            $feature->value = $value;
            if ($description !== null) {
                $feature->description = $description;
            }
            if ($type !== null) {
                $feature->type = $type;
            }
            if (!empty($metadata)) {
                $feature->metadata = $metadata;
            }
            $feature->save();
        } else {
            $this->addFeature([
                'name' => $name,
                'value' => $value,
                'description' => $description,
                'type' => $type,
                'metadata' => $metadata
            ]);
        }
    }

    public function hasFeature(string $name): bool
    {
        return $this->features()->where('name',$name)->where('value', 'true')->exists();
    }
}