# Intervio — Project Documentation

> A mini video interview platform built with Laravel + Inertia.js + Vue 3.
> Covers: Laravel, Vue 3, Tailwind CSS, WebSocket (Laravel Echo + Soketi), WebRTC.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Tech Stack](#2-tech-stack)
3. [User Roles](#3-user-roles)
4. [User Stories](#4-user-stories)
5. [Database Design](#5-database-design)
6. [API / Route Structure](#6-api--route-structure)
7. [WebSocket Events](#7-websocket-events)
8. [WebRTC Flow](#8-webrtc-flow)
9. [Folder Structure](#9-folder-structure)
10. [Libraries & Packages](#10-libraries--packages)
11. [Phase-by-Phase Build Plan](#11-phase-by-phase-build-plan)
12. [Environment Variables](#12-environment-variables)

---

## 1. Project Overview

**Intervio** is a mini video interview platform where an interviewer can create a room, invite a candidate via link, and conduct a live video interview with real-time text chat on the side.

### Core Features

- Auth (register, login, logout)
- Interviewer creates an interview room
- Candidate joins via a shareable link
- Real-time presence — both parties see when the other joins (WebSocket)
- Peer-to-peer video call when both are in the room (WebRTC)
- Text chat during the call (WebSocket)
- Room status management (waiting, active, ended)

---

## 2. Tech Stack

| Layer | Technology |
|---|---|
| Backend framework | Laravel 11 |
| Frontend rendering | Inertia.js + Vue 3 (Composition API + `<script setup>`) |
| Styling | Tailwind CSS |
| Auth scaffolding | Laravel Breeze (Inertia + Vue) |
| Database | MySQL |
| Real-time / WebSocket | Laravel Echo + Soketi (self-hosted Pusher) |
| Video call | Native WebRTC API (with Simple-peer as helper) |
| Queue / background jobs | Laravel Queue (database driver for local, Redis for prod) |
| Local dev server | Vite (bundled with Breeze) |

---

## 3. User Roles

| Role | Description |
|---|---|
| `interviewer` | Creates rooms, manages interviews, starts/ends the call |
| `candidate` | Joins via invite link, participates in the call |

> For simplicity, role is stored as a column on the `users` table.

---

## 4. User Stories

### Interviewer

- As an interviewer, I want to register and log in so I can access my dashboard.
- As an interviewer, I want to create an interview room with a title and optional scheduled time.
- As an interviewer, I want to copy a shareable link to send to the candidate.
- As an interviewer, I want to see when the candidate has joined the room in real time.
- As an interviewer, I want to start the video call once both of us are in the room.
- As an interviewer, I want to send and receive text messages during the call.
- As an interviewer, I want to end the call and mark the room as completed.
- As an interviewer, I want to see a list of all my past and upcoming rooms.

### Candidate

- As a candidate, I want to open the invite link without needing to register.
- As a candidate, I want to enter my name before joining the room.
- As a candidate, I want to see a waiting screen until the interviewer starts the call.
- As a candidate, I want to participate in the video call with audio and video.
- As a candidate, I want to send and receive text messages during the call.
- As a candidate, I want to know when the interview has ended.

---

## 5. Database Design

### `users`

| Column | Type | Notes |
|---|---|---|
| id | bigint (PK) | |
| name | varchar(255) | |
| email | varchar(255) | unique |
| password | varchar(255) | hashed |
| role | enum('interviewer', 'candidate') | default: interviewer |
| email_verified_at | timestamp | nullable |
| remember_token | varchar(100) | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `rooms`

| Column | Type | Notes |
|---|---|---|
| id | bigint (PK) | |
| user_id | bigint (FK → users.id) | the interviewer who created it |
| title | varchar(255) | |
| slug | varchar(255) | unique, used in invite link |
| status | enum('waiting', 'active', 'ended') | default: waiting |
| scheduled_at | timestamp | nullable |
| started_at | timestamp | nullable |
| ended_at | timestamp | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `room_participants`

| Column | Type | Notes |
|---|---|---|
| id | bigint (PK) | |
| room_id | bigint (FK → rooms.id) | |
| name | varchar(255) | candidate's display name |
| joined_at | timestamp | |
| left_at | timestamp | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `messages`

| Column | Type | Notes |
|---|---|---|
| id | bigint (PK) | |
| room_id | bigint (FK → rooms.id) | |
| sender_name | varchar(255) | either interviewer name or candidate name |
| sender_role | enum('interviewer', 'candidate') | |
| body | text | |
| created_at | timestamp | |
| updated_at | timestamp | |

### Relationships

```
users        → has many → rooms
rooms        → belongs to → users
rooms        → has many → room_participants
rooms        → has many → messages
```

---

## 6. API / Route Structure

> All routes use Inertia responses (not JSON) except WebSocket signaling.

### Auth routes (from Breeze)

```
GET  /register          → RegisteredUserController@create
POST /register          → RegisteredUserController@store
GET  /login             → AuthenticatedSessionController@create
POST /login             → AuthenticatedSessionController@store
POST /logout            → AuthenticatedSessionController@destroy
```

### Interviewer routes (auth middleware)

```
GET  /dashboard                     → DashboardController@index
GET  /rooms                         → RoomController@index
GET  /rooms/create                  → RoomController@create
POST /rooms                         → RoomController@store
GET  /rooms/{slug}                  → RoomController@show
POST /rooms/{slug}/start            → RoomController@start
POST /rooms/{slug}/end              → RoomController@end
```

### Candidate routes (no auth required)

```
GET  /join/{slug}                   → JoinController@show
POST /join/{slug}                   → JoinController@store   (submit name, enter room)
GET  /join/{slug}/room              → JoinController@room    (the actual call page)
```

### WebRTC signaling (AJAX / fetch — not Inertia)

```
POST /signal/{slug}/offer           → SignalController@offer
POST /signal/{slug}/answer          → SignalController@answer
POST /signal/{slug}/ice             → SignalController@ice
```

> These signaling routes broadcast WebSocket events back to peers via Laravel Broadcasting.

---

## 7. WebSocket Events

Using **Laravel Broadcasting** with **Soketi** as the WebSocket server.

### Channel naming

```
presence-room.{slug}     → presence channel (tracks who is online)
private-room.{slug}      → private channel (messages, signaling)
```

### Events

| Event class | Channel | Triggered when | Payload |
|---|---|---|---|
| `CandidateJoined` | presence-room.{slug} | candidate submits name and enters room | name, joined_at |
| `CallStarted` | presence-room.{slug} | interviewer clicks Start Call | started_at |
| `MessageSent` | presence-room.{slug} | either party sends a chat message | sender_name, sender_role, body, created_at |
| `WebRtcOffer` | private-room.{slug} | interviewer sends SDP offer | sdp |
| `WebRtcAnswer` | private-room.{slug} | candidate sends SDP answer | sdp |
| `IceCandidate` | private-room.{slug} | either party sends ICE candidate | candidate |
| `CallEnded` | presence-room.{slug} | interviewer ends the call | ended_at |

### Frontend subscription (Vue 3 composable)

```javascript
// composables/useRoom.js
import { onMounted, onUnmounted } from 'vue'

export function useRoom(slug) {
  let channel

  onMounted(() => {
    channel = window.Echo.join(`room.${slug}`)
      .here((users) => { /* set initial presence list */ })
      .joining((user) => { /* candidate joined */ })
      .leaving((user) => { /* candidate left */ })
      .listen('MessageSent', (e) => { /* add message to list */ })
      .listen('CallStarted', (e) => { /* trigger WebRTC offer */ })
      .listen('CallEnded', (e) => { /* show ended screen */ })
  })

  onUnmounted(() => {
    window.Echo.leave(`room.${slug}`)
  })

  return { channel }
}
```

---

## 8. WebRTC Flow

### Concept

WebRTC is peer-to-peer video/audio. The two browsers connect directly after exchanging **signaling messages** (SDP offer/answer + ICE candidates) through your server.

### Step-by-step flow

```
1. Both parties open the room page
2. Interviewer clicks "Start Call"
   → Laravel broadcasts CallStarted event
3. Interviewer's browser creates RTCPeerConnection
   → Creates SDP offer
   → Posts offer to POST /signal/{slug}/offer
   → Laravel broadcasts WebRtcOffer event to candidate
4. Candidate's browser receives offer
   → Creates RTCPeerConnection
   → Sets remote description (the offer)
   → Creates SDP answer
   → Posts answer to POST /signal/{slug}/answer
   → Laravel broadcasts WebRtcAnswer event to interviewer
5. Interviewer receives answer
   → Sets remote description (the answer)
6. Both sides exchange ICE candidates via POST /signal/{slug}/ice
   → Laravel broadcasts IceCandidate to the other party
7. Connection established — video/audio streams directly peer-to-peer
```

### Frontend WebRTC setup (simplified)

```javascript
// composables/useWebRTC.js
import { ref } from 'vue'

export function useWebRTC() {
  const localStream = ref(null)
  const remoteStream = ref(null)
  let pc = null

  async function init() {
    localStream.value = await navigator.mediaDevices.getUserMedia({ video: true, audio: true })
    pc = new RTCPeerConnection({
      iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
    })
    localStream.value.getTracks().forEach(track => pc.addTrack(track, localStream.value))
    pc.ontrack = (e) => { remoteStream.value = e.streams[0] }
    pc.onicecandidate = (e) => {
      if (e.candidate) postIce(e.candidate)
    }
  }

  async function createOffer() {
    await init()
    const offer = await pc.createOffer()
    await pc.setLocalDescription(offer)
    return offer
  }

  async function handleOffer(offer) {
    await init()
    await pc.setRemoteDescription(offer)
    const answer = await pc.createAnswer()
    await pc.setLocalDescription(answer)
    return answer
  }

  async function handleAnswer(answer) {
    await pc.setRemoteDescription(answer)
  }

  async function handleIce(candidate) {
    await pc.addIceCandidate(candidate)
  }

  return { localStream, remoteStream, createOffer, handleOffer, handleAnswer, handleIce }
}
```

---

## 9. Folder Structure

```
intervio/
├── app/
│   ├── Events/
│   │   ├── CandidateJoined.php
│   │   ├── CallStarted.php
│   │   ├── CallEnded.php
│   │   ├── MessageSent.php
│   │   ├── WebRtcOffer.php
│   │   ├── WebRtcAnswer.php
│   │   └── IceCandidate.php
│   ├── Http/
│   │   └── Controllers/
│   │       ├── DashboardController.php
│   │       ├── RoomController.php
│   │       ├── JoinController.php
│   │       └── SignalController.php
│   └── Models/
│       ├── User.php
│       ├── Room.php
│       ├── RoomParticipant.php
│       └── Message.php
├── database/
│   ├── migrations/
│   │   ├── create_rooms_table.php
│   │   ├── create_room_participants_table.php
│   │   └── create_messages_table.php
│   └── seeders/
│       └── DatabaseSeeder.php
├── resources/
│   └── js/
│       ├── Pages/
│       │   ├── Auth/
│       │   │   ├── Login.vue
│       │   │   └── Register.vue
│       │   ├── Dashboard.vue
│       │   ├── Rooms/
│       │   │   ├── Index.vue
│       │   │   ├── Create.vue
│       │   │   └── Show.vue          ← interviewer room page
│       │   └── Join/
│       │       ├── Show.vue          ← candidate name entry
│       │       └── Room.vue          ← candidate call page
│       ├── composables/
│       │   ├── useRoom.js            ← WebSocket subscriptions
│       │   └── useWebRTC.js          ← WebRTC logic
│       ├── Components/
│       │   ├── ChatBox.vue
│       │   ├── VideoPlayer.vue
│       │   └── RoomStatusBadge.vue
│       └── app.js
├── routes/
│   └── web.php
└── config/
    └── broadcasting.php
```

---

## 10. Libraries & Packages

### Backend (Composer)

| Package | Purpose | Install |
|---|---|---|
| `laravel/breeze` | Auth scaffolding with Inertia + Vue | `composer require laravel/breeze` then `php artisan breeze:install vue` |
| `laravel/reverb` or Soketi | WebSocket server | Use Soketi for local dev (Docker) |
| `pusher/pusher-php-server` | Required by Laravel Broadcasting even when using Soketi | `composer require pusher/pusher-php-server` |

### Frontend (npm)

| Package | Purpose | Install |
|---|---|---|
| `laravel-echo` | WebSocket client, works with Pusher/Soketi | included with Breeze |
| `pusher-js` | Required by Laravel Echo | `npm install pusher-js` |
| `simple-peer` | WebRTC wrapper (optional, simplifies the API) | `npm install simple-peer` |
| `@inertiajs/vue3` | Inertia Vue 3 adapter | included with Breeze |
| `tailwindcss` | CSS utility framework | included with Breeze |

### Dev tools

| Tool | Purpose |
|---|---|
| Soketi (Docker) | Self-hosted Pusher-compatible WebSocket server |
| Laravel Telescope | Debug panel for local dev |
| Vite | Frontend build tool (included with Laravel) |

### Soketi — quick local setup

```bash
docker run -p 6001:6001 quay.io/soketi/soketi
```

Then point your `.env` to it:

```
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=app-id
PUSHER_APP_KEY=app-key
PUSHER_APP_SECRET=app-secret
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
```

---

## 11. Phase-by-Phase Build Plan

### Phase 1 — Auth + Rooms (Laravel + Inertia + Vue 3)

**Goal:** Get auth working, interviewer can create and view rooms.

- Install Laravel + Breeze (Inertia + Vue preset)
- Run migrations for `users` (add `role` column), `rooms`
- Build `RoomController` — index, create, store, show
- Build `Dashboard.vue`, `Rooms/Index.vue`, `Rooms/Create.vue`, `Rooms/Show.vue`
- Generate room slug on create (`Str::slug` + unique check)
- Show shareable link on room detail page

**Laravel concepts covered:** Inertia responses, Eloquent, form validation, middleware, route model binding

---

### Phase 2 — Candidate Join Flow

**Goal:** Candidate opens invite link, enters name, lands on room page.

- Build `JoinController` — show (name form), store (save participant), room (call page)
- No auth required for candidate routes
- On submit, save to `room_participants`, store name in session
- Candidate sees a "Waiting for interviewer..." screen
- Interviewer's room page shows participant list

**Laravel concepts covered:** guest routes, session, Eloquent create, Inertia shared data

---

### Phase 3 — Real-time Presence (WebSocket)

**Goal:** Both parties see each other's presence in real time.

- Set up Soketi locally via Docker
- Configure `config/broadcasting.php` and `.env`
- Create `CandidateJoined` event — implement `ShouldBroadcast`, broadcast on `presence-room.{slug}`
- Dispatch event when candidate submits name
- On frontend, set up `useRoom.js` composable with `Echo.join()`
- Show "Candidate is here" notification on interviewer's screen
- Create `MessageSent` event + broadcast
- Build `ChatBox.vue` — input, send button, message list
- Wire up chat on both room pages

**Laravel concepts covered:** events, broadcasting, presence channels, Echo

---

### Phase 4 — Video Call (WebRTC)

**Goal:** Video call starts when interviewer clicks Start Call.

- Create `CallStarted` event — broadcast to both parties
- Create `WebRtcOffer`, `WebRtcAnswer`, `IceCandidate` events
- Build `SignalController` — receive offer/answer/ICE, broadcast to other party
- Build `useWebRTC.js` composable
- Build `VideoPlayer.vue` — display local and remote video streams
- Interviewer clicks Start Call → creates offer → broadcasts → candidate answers
- ICE candidates exchanged → streams connected
- Create `CallEnded` event — interviewer ends call, both see ended screen, room status updated

**WebRTC concepts covered:** RTCPeerConnection, SDP offer/answer, ICE candidates, getUserMedia, STUN server

---

### Phase 5 — Polish

**Goal:** Make it presentable for a portfolio / interview demo.

- Room status badge (waiting / active / ended)
- Mute/unmute toggle
- Camera on/off toggle
- Responsive layout with Tailwind
- Error handling (camera permission denied, room not found, room already ended)
- Basic loading states on Inertia page transitions

---

## 12. Environment Variables

```dotenv
APP_NAME=Intervio
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=intervio
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=pusher
CACHE_DRIVER=file
QUEUE_CONNECTION=database
SESSION_DRIVER=file

PUSHER_APP_ID=app-id
PUSHER_APP_KEY=app-key
PUSHER_APP_SECRET=app-secret
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
PUSHER_APP_CLUSTER=mt1

VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

---

*Documentation version 1.0 — Intervio project*
