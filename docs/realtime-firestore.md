# Realtime Events via Firestore (Server Publish, Client Read)

This document describes the backend implementation that publishes Laravel broadcast events to Firebase Firestore for realtime delivery to clients. Firestore is used as a transient event channel, not as permanent storage.

## Overview

- Laravel events that implement `ShouldBroadcast` or `ShouldBroadcastNow` are captured.
- Each event is written to a local outbox table in the same database.
- A queued job publishes the outbox event to Firestore.
- Firestore TTL deletes old event documents automatically.
- Clients read from Firestore only (no client writes).

## Data Model

Table: `realtime_event_outbox`

- `id` (PK)
- `event` (string)
- `organization_id` (nullable string)
- `target_user_id` (nullable string)
- `payload` (json)
- `published_at` (nullable timestamp)
- `attempts` (int, default 0)
- `last_error` (nullable text)
- `created_at`, `updated_at`

## Firestore Document

Collection: `realtime_events` (configurable)

Document ID: outbox record `id`

Fields:
- `event`
- `organization_id`
- `target_user_id`
- `payload` (event payload)
- `at` (event timestamp)
- `expires_at` (TTL timestamp)

## Configuration

Config file: `config/firebase.php`

Environment variables:
- `FIREBASE_PROJECT_ID`
- `FIREBASE_CREDENTIALS` (path to service account JSON)
- `FIREBASE_DATABASE` (optional, defaults to `(default)`)
- `FIREBASE_REALTIME_COLLECTION` (default `realtime_events`)
- `FIREBASE_REALTIME_TTL_SECONDS` (default 3600)
- `FIREBASE_REALTIME_PUBLISH_ENABLED` (default true)

## PHP Extensions

Firestore SDK requires `ext-grpc` and `ext-protobuf` for PHP.

## Publishing Flow

1. Any event that implements `ShouldBroadcast` or `ShouldBroadcastNow` is intercepted by `PublishRealtimeEventListener`.
2. Listener persists the event to the outbox table.
3. `PublishRealtimeEventJob` publishes to Firestore and marks `published_at`.
4. Job retries on failure (queue retry policy).

## Security Rules (suggested)

Clients should only read. No client writes.

Example Firestore rules:
```
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /realtime_events/{doc} {
      allow read: if request.auth != null
        && request.auth.token.organization_id == resource.data.organization_id
        && (
          !('target_user_id' in resource.data)
          || resource.data.target_user_id == request.auth.uid
        );
      allow write: if false;
    }
  }
}
```

## TTL Setup

Enable TTL on `realtime_events.expires_at` in the Firebase console. This ensures event documents are deleted automatically.

## Notes

- Firestore is used as a transient channel. The authoritative data remains in MySQL.
- You can disable publishing with `FIREBASE_REALTIME_PUBLISH_ENABLED=false`.
- If you still use Reverb for web, this approach can run in parallel during migration.
