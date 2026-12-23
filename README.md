# JS Addons
 <img src="https://raw.githubusercontent.com/ticgal/jsaddons/multimedia/jsaddons.png" alt="JS Addons Logo" height="250px" width="250px" class="js-lazy-loaded">

[![License](https://img.shields.io/badge/License-GNU%20AGPLv3-blue.svg)](https://github.com/ticgal/jsaddons/blob/main/LICENSE)
[![Twitter](https://img.shields.io/badge/Twitter-TICgal-blue.svg)](https://twitter.com/ticgalcom)
[![TICgal](https://img.shields.io/badge/Web-TICgal-blue.svg)](https://tic.gal/)

## Forked Version Notice

This is a modified version of the original JS Addons plugin.

**Original Project:** [ticgal/jsaddons](https://github.com/ticgal/jsaddons)
**Original Authors:** TICgal

### Modifications

- **2025-11-03** - Arctusol - Fork created for custom development and enhancements

All modifications are released under the same GNU AGPLv3 license as the original project.

---

 JS Addons is developed to allow the use of several useful web tools in GLPI by inserting JavaScript snippets for them to execute.  

Currently, **JS Addons** supports:

  - [Genial Agent](https://wearegenial.com) - AI chat agent with GLPI context injection

## How to use

### Install

Install the plugin as usual. Compatible with GLPI 10.0.x, 11.0.x and 12.0.x.

After upgrading GLPI itself to version 12, GLPI suspends all plugins. Resume them from the plugins page or with `php bin/console plugin:resume_execution`, then update Genial Addons to 3.5.0 or later. Settings and saved widget positions are kept.

### Permissions

The user profile must be able to edit GLPI configuration. This user will usually need a Super-Admin profile.

### Setup

There is a new **JS Addons** under **Setup** menu once the plugin is enabled. Click on it.

It will show supported Addons, and if their status.

Click on the one you want to configure. You need the Key, Tag, URL or whatever code it is embedded on the JavaScript snippet.

Note: Setting up every service is out of the scope of this . Each of them has its own support; you can contact to get the codes or learn how to use them.

#### Genial Agent

Login to your Genial dashboard at [wearegenial.com](https://wearegenial.com). Navigate to your agent settings to find your Agent ID.

Copy your Agent ID and paste it into the Genial Agent form. Activate it. The Genial Agent chat bubble will appear in your GLPI interface.

**⚠️ Important:** The Genial Agent integration includes automatic GLPI context injection. When users interact with the agent, their GLPI profile information (name, email, entity, location, etc.) is automatically sent to provide personalized assistance. This requires the `ajax/context.php` file to have proper read permissions (644).

##### Performance & Database Load

The Genial Agent integration fetches user context on **every page load**. To minimize database load:

**Optimizations implemented:**
- ✅ **Optimized ticket queries** - Uses JOIN instead of N+1 queries for category, entity, and location (reduces 3×N queries)
- ✅ **Configurable ticket limit** - Default: 3 tickets (max: 100)
- ✅ **Selective field loading** - Only enabled fields are included in queries

**Database queries per page load:**
- **Without tickets enabled:** ~3-5 queries (user info, email, entity, location)
- **With tickets enabled (default 3 tickets):** ~11 queries (base queries + 3 tickets + 2×3 for requester/assigned users)
- **With tickets enabled (max 100 tickets):** ~203 queries (base + 100 tickets + 2×100 for users)

**Recommendations:**
1. **Keep ticket limit low** (3-10 recommended) for production environments
2. **Disable unused fields** in Genial configuration to reduce query complexity
3. **Monitor database load** if enabling for many simultaneous users (50+)
4. **Consider caching** for high-traffic instances (not currently implemented)

**For high-traffic deployments (100+ concurrent users):**
- Consider implementing a caching layer (Redis/Memcached) for context data (TTL: 30-60s)
- Monitor `ajax/context.php` response time in production
- Disable ticket fetching if not essential for your use case

#### Genial Agent – Contexte envoyé

- Source des données :
   - `ajax/context.php` lit la session GLPI (utilisateur déjà authentifié) et charge `User`, `Entity`, `Location`, et l’email par défaut via `UserEmail::getDefaultForUser`.
   - Aucune authentification supplémentaire : la session courante GLPI doit exister (vérifiée par `Session::checkLoginUser`).
- Champs retournés par `context.php` (JSON) :
   - `user_id`, `firstname`, `lastname`, `email`
   - `phone`, `mobile`
   - `profile_name`
   - `entity_id`, `entity_name`
   - `location_id`, `location_name`
   - `business_unit` (stocké dans `User.comment`)
- Côté navigateur : `js/genial.js` fait un `fetch` sur `ajax/context.php` puis envoie ces données à l’iframe du widget Genial via `postMessage` (`type: "contextData"`, `payload` = JSON stringify du contexte). Plusieurs tentatives sont faites pour trouver l’iframe.

Diagramme de flux (mermaid) :

```mermaid
sequenceDiagram
      participant Browser as Navigateur GLPI
      participant Context as /plugins/jsaddons/ajax/context.php
      participant GLPI as GLPI (session & DB)
      participant Widget as Iframe Genial

      Browser->>Context: GET contexte (fetch)
      Context->>GLPI: Lit session + User/Entity/Location
      GLPI-->>Context: Données utilisateur (JSON)
      Context-->>Browser: {user_id, firstname, lastname, email, phone, mobile, profile_name, entity_id/name, location_id/name, business_unit}
      Browser->>Widget: postMessage type=contextData payload=JSON
      Widget-->>Browser: (consomme pour pré-remplir le query)
```

## Development with Docker

### Prerequisites

- Docker and Docker Compose installed
- Git

### Local Development Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/arctusol/jsaddons.git
   cd jsaddons
   ```

2. **Ensure proper file permissions:**
   ```bash
   chmod 644 ajax/context.php
   ```

3. **Start the Docker environment:**
   ```bash
   docker-compose up -d
   ```

   This will:
   - Start a MariaDB 10.11 database
   - Build and start GLPI 10.0.15 with Apache/PHP 8.1
   - Mount the jsaddons plugin as a read-only volume
   - Expose GLPI on http://localhost:8080

4. **Access GLPI:**
   - URL: http://localhost:8080
   - Default credentials: `glpi/glpi`

5. **Install and activate the plugin:**
   - Navigate to Setup > Plugins
   - Click "Install" on JS Addons
   - Click "Enable"

### Making Changes

The plugin files are mounted as volumes, so changes are reflected immediately. For JavaScript changes:

```bash
# Restart GLPI container to reload JS files
docker-compose restart glpi
```

### Stopping the Environment

```bash
docker-compose down
```

To remove all data (database, files, etc.):
```bash
docker-compose down -v
```

### Viewing Logs

```bash
# GLPI application logs
docker-compose logs -f glpi

# Database logs
docker-compose logs -f mysql
```

### Architecture

- **Dockerfile.glpi**: Custom GLPI 10.0.15 image with PHP 8.1
- **docker-compose.yml**: Orchestrates MySQL and GLPI services
- **scripts/init-glpi.sh**: Automated GLPI installation script (not currently used, manual setup required)

## Support

Please open an issue for bug reports or feature requests.
