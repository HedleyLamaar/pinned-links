# YOURLS Pinned Links

[![Listed in Awesome YOURLS!](https://img.shields.io/badge/Awesome-YOURLS-C5A3BE)](https://github.com/YOURLS/awesome/)

A [YOURLS](https://yourls.org/) plugin that lets administrators pin important short links to the top of the admin interface—between the manual URL entry bar and the main link list.

## Features

* **One-Click AJAX Pinning:** Adds a pushpin button to the left of the Stats button in the Actions column and widens the admin layout slightly so all 5 buttons fit cleanly without page reloads.
* **Regular & Compact Display Modes:**
  * **Regular:** Full replica of a standard YOURLS link row with native Stats, Share, Edit, and Delete actions.
  * **Compact:** Single-line rows displaying `short link | first 50 characters of title (with ellipsis) | optional click count` and a small unpin icon.
* **Responsive 2-Column Compact Layout:** Optional 2-column grid at full screen width with a center divider that automatically collapses to 1 column on narrower screens.
* **Reordering & Auto-Sync:** New pins appear at the top with optional up/down reorder arrows. Deleting or renaming a link automatically updates the pinned list.
* **Pagination Visibility & Cleanup Controls:** Choose whether pinned links appear on every admin list page or page 1 only, and optionally clear saved pins/settings on plugin deactivation.
* **No Custom Database Tables:** Stores pinned keywords and preferences in the native YOURLS `options` table.

## Requirements

* YOURLS 1.9+ (tested on YOURLS 1.10.6 / PHP 8.x)

## Installation

1. Clone or download this repository into your YOURLS `user/plugins/` directory:
   ```bash
   cd /path/to/yourls/user/plugins
   git clone [https://github.com/HedleyLamaar/pinned-links.git](https://github.com/HedleyLamaar/pinned-links.git)
License
MIT — see LICENSE.
