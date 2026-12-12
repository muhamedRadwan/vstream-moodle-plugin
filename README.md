# VStream Video Activity Plugin for Moodle (`mod_vstream`)

Official Moodle 4.0–5.0+ activity plugin for **VStream** protected video hosting, Enterprise Multi-DRM, dynamic student watermarking, watch-progress resume, and native Moodle Activity Completion.

## Features

- **1-Click Quick-Connect (`vsmd_*`):** Connect your Moodle site directly to VStream Dashboard with automatic domain allowlisting, scoped API key provisioning, and per-library signing secrets.
- **Zero-Latency Local Token Signing (`vst.*`):** Generates HMAC-SHA256 signed playback URLs directly in PHP with no extra API hop on lesson views.
- **Automatic Student Watermarking:** Dynamically stamps each Moodle student's name, email, username, ID, ID number, IP, or course name inside the signed playback token.
- **Basic & Enterprise Multi-DRM Ready:** Full `encrypted-media` iframe permissions, `strict-origin-when-cross-origin` referrer policy, and zero `backdrop-filter` overlays for hardware screen-capture protection.
- **Native Moodle Activity Completion & Resume:** Listens to VStream's verified `postMessage` player bridge to persist watch progress, resume from the last watched second, and mark Moodle Activity Completion once the configured percentage threshold is reached.
- **Paste Any VStream Player URL or Pick from Library:** Teachers can browse their VStream libraries directly inside Moodle's activity form or paste any `https://app.v-stream.net/player/{uuid}` URL.
- **Bilingual (`en` & `ar`), Course Backup/Restore, and GDPR Privacy API.**

## Installation

1. Download `vstream.zip` from **VStream Dashboard → Developer API → Moodle Plugin** (or `/api/v1/integrations/moodle/plugin/download`).
2. In Moodle, open **Site administration → Plugins → Install plugins**.
3. Upload `vstream.zip` and follow the on-screen upgrade prompt.
4. Go to **Site administration → Plugins → Activity modules → VStream Video** and click **Connect to VStream**.
5. Inside any Moodle course, click **Add an activity or resource → VStream Video**.
