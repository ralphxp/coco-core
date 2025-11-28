<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Models\Artifiact;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Artifact Service Interface for dependency injection
 * 
 * Defines the contract for artifact-related operations in the coco-core module.
 * Provides methods for artifact management, file operations, and metadata handling.
 */
interface ArtifactServiceInterface
{
    /**
     * Create a new artifact
     * 
     * @param array $data Artifact data
     * @return Artifiact
     * @throws \Exception If artifact creation fails
     */
    public function create(array $data): Artifiact;

    /**
     * Update existing artifact
     * 
     * @param string $id Artifact ID
     * @param array $data Updated artifact data
     * @return Artifiact
     * @throws \Exception If artifact not found or update fails
     */
    public function update(string $id, array $data): Artifiact;

    /**
     * Delete artifact
     * 
     * @param string $id Artifact ID
     * @return bool
     * @throws \Exception If artifact not found or deletion fails
     */
    public function delete(string $id): bool;

    /**
     * Find artifact by ID
     * 
     * @param string $id Artifact ID
     * @return Artifiact|null
     */
    public function find(string $id): ?Artifiact;

    /**
     * Get artifacts by owner
     * 
     * @param string $ownerType Owner type (model class)
     * @param string $ownerId Owner ID
     * @return Collection
     */
    public function getByOwner(string $ownerType, string $ownerId): Collection;

    /**
     * Get artifacts by name
     * 
     * @param string $name Artifact name
     * @param string|null $ownerType Owner type filter
     * @return Collection
     */
    public function findByName(string $name, ?string $ownerType = null): Collection;

    /**
     * Get artifacts by value
     * 
     * @param string $value Artifact value
     * @param string|null $ownerType Owner type filter
     * @return Collection
     */
    public function findByValue(string $value, ?string $ownerType = null): Collection;

    /**
     * Add or update artifact
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param string $name Artifact name
     * @param string $value Artifact value
     * @return Artifiact
     * @throws \Exception If operation fails
     */
    public function addOrUpdate(string $ownerType, string $ownerId, string $name, string $value): Artifiact;

    /**
     * Remove artifact by name
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param string $name Artifact name
     * @return bool
     */
    public function removeByName(string $ownerType, string $ownerId, string $name): bool;

    /**
     * Get artifact value by name
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param string $name Artifact name
     * @param string|null $default Default value if not found
     * @return string|null
     */
    public function getValue(string $ownerType, string $ownerId, string $name, ?string $default = null): ?string;

    /**
     * Check if artifact exists by name
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param string $name Artifact name
     * @return bool
     */
    public function hasArtifact(string $ownerType, string $ownerId, string $name): bool;

    /**
     * Get all artifacts as key-value array
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @return array
     */
    public function toArray(string $ownerType, string $ownerId): array;

    /**
     * Sync artifacts (replace all artifacts for owner)
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param array $artifacts Array of name-value pairs
     * @return bool
     * @throws \Exception If sync fails
     */
    public function sync(string $ownerType, string $ownerId, array $artifacts): bool;

    /**
     * Upload file and create artifact
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param UploadedFile $file Uploaded file
     * @param string|null $name Optional artifact name
     * @return Artifiact
     * @throws \Exception If upload fails
     */
    public function upload(string $ownerType, string $ownerId, UploadedFile $file, ?string $name = null): Artifiact;

    /**
     * Download artifact file
     * 
     * @param string $id Artifact ID
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|null
     * @throws \Exception If artifact not found or file not found
     */
    public function download(string $id): ?\Symfony\Component\HttpFoundation\BinaryFileResponse;

    /**
     * Get artifact file URL
     * 
     * @param string $id Artifact ID
     * @return string|null
     */
    public function getFileUrl(string $id): ?string;

    /**
     * Get file size
     * 
     * @param string $id Artifact ID
     * @return int|null
     */
    public function getFileSize(string $id): ?int;

    /**
     * Get file MIME type
     * 
     * @param string $id Artifact ID
     * @return string|null
     */
    public function getFileMimeType(string $id): ?string;

    /**
     * Validate file upload
     * 
     * @param UploadedFile $file Uploaded file
     * @param array $rules Validation rules
     * @return array Validation result
     */
    public function validateFile(UploadedFile $file, array $rules = []): array;

    /**
     * Generate file thumbnail
     * 
     * @param string $id Artifact ID
     * @param array $options Thumbnail options
     * @return string|null Thumbnail URL
     * @throws \Exception If thumbnail generation fails
     */
    public function generateThumbnail(string $id, array $options = []): ?string;

    /**
     * Get artifacts by type
     * 
     * @param string $type Artifact type
     * @param string|null $ownerType Owner type filter
     * @return Collection
     */
    public function getByType(string $type, ?string $ownerType = null): Collection;

    /**
     * Search artifacts
     * 
     * @param string $query Search query
     * @param array $filters Additional filters
     * @return Collection
     */
    public function search(string $query, array $filters = []): Collection;

    /**
     * Get artifact statistics
     * 
     * @param string|null $ownerType Owner type filter
     * @return array
     */
    public function getStatistics(?string $ownerType = null): array;

    /**
     * Clean up orphaned artifacts
     * 
     * @return int Number of cleaned artifacts
     */
    public function cleanupOrphans(): int;

    /**
     * Bulk update artifacts
     * 
     * @param array $updates Array of updates with 'id' and 'data' keys
     * @return array Results with success/failure status
     */
    public function bulkUpdate(array $updates): array;

    /**
     * Export artifacts data
     * 
     * @param string $ownerType Owner type
     * @param string $ownerId Owner ID
     * @param string $format Export format (json, csv, xml)
     * @return string Exported data
     * @throws \Exception If export fails
     */
    public function export(string $ownerType, string $ownerId, string $format = 'json'): string;
}