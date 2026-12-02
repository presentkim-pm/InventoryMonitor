# Changelog

## 6.3.0 (2026-12-02)

### ✨ Features
- `/feedbacksound [on|off|volume <0~1>]` lets each player switch the feedback sounds and set their volume
  (`FeedbackPreferences` of play-sound-utils 4.2; the first plugin that starts registers it). The sounds follow the
  setting of the player; `feedback-sound` of `config.yml` still turns them off for the whole server.
- The Korean translation of the new libcommand message `commands.generic.syntax` (the wrong argument is shown as
  `>>argument<<`).

### 🐛 Fixes
- When the player a viewer is watching joins or leaves, only one sound plays (the join / leave sound). The close sound of
  the screen played on top of it before.

### ♻️ Changes
- Requires `presentkim/libcommand` `^3.2` and `presentkim/play-sound-utils` `^4.2` (bundled in the phar).
- The plugin and its resource pack are 6.3.0.
- The model of the monitor screen is a `ClientEntity` of [presentkim/client-entity-utils](https://github.com/presentkim-pm/client-entity-utils)
  `^3.0` (bundled in the phar), instead of packets built by the plugin. It looks and behaves the same.

## 6.2.0 (2026-12-01)

### ⚠️ Breaking changes
- Requires `presentkim/libcommand` `^3.1`, `libmultilingual` `^2.1` and `play-sound-utils` `^4.1` (bundled in the phar).
- The command is configured in `command.yml` (label `inventorymonitor`) instead of the `command.*` keys of
  `config.yml`. The old values are copied into `command.yml` once on the first start, when `command.yml` does not exist
  yet; after that `command.*` in `config.yml` is ignored.
- The language files moved from `lang/<lang>/lang.ini` to `locale/<lang>.ini` of the data folder. Messages are sent in
  each player's own language now, so `settings.language` is ignored, and edited `lang.ini` files are not read: copy your
  changes to the new files.
- The per-language `config.yml` templates are one file now (comments in English). Existing config files keep working.

### ✨ Features
- `/inventorymonitor <player>` is built with libcommand: the clients complete the online players and the offline players
  that have saved data (the `allplayer` enum), and show the translated description. Only players in game can use it. The
  name, aliases and permission (`inventorymonitor.cmd`) are unchanged.
- Messages, the screen label (online / offline) and the window title are shown in the viewer's language, with Korean
  particles (`{%0:은/는}`) and a Korean translation of the libcommand messages.
- Feedback sounds (`FeedbackSounds`): `open()` when the monitor opens, `close()` when it closes and `error()` when the
  player cannot be found. They can be switched off with the new `feedback-sound: true` key of `config.yml`.
- When the player a viewer is watching joins or leaves, the viewer's screen is closed and an action bar message
  (`{name}님이 접속했습니다` / `나갔습니다`, translated) with a short sound tells why.

### 🔄 Changes
- Removed `PluginLang` and the code that handled the server language only.
- The plugin and its resource pack are 6.2.0.

## 6.1.0 (2026-11-28)

### ✨ Added
- The screen is laid out like the vanilla inventory: armor column, the player's model and the offhand, then the main
  inventory and hotbar. Two square tabs with a chest and an ender chest icon (the items of slots 72 and 73) stand on the
  top edge of the target's frame, as in the vanilla tabbed screens, and the frame's title is the target's name and
  status. In the classic UI the viewer's own
  inventory is a second frame of the same height beside it, with the close button.
- The model is a puppet sent only to the viewer (under the viewer's feet, removed when the screen closes): a player
  with the target's skin, or a wither skeleton for an offline target. It wears the target's armor, main-hand and
  off-hand items and follows their changes. Emotes and movements of the target are not shown.
- The hotbar slot the target holds is framed, and the frame follows the target's selection (an offline player's saved
  selection).
- Slots 43 (the model's actor id) and 44 (the held hotbar slot) are data slots now; no slot is reserved. Slots 72 and
  73 hold the tab icons, so the screen has 74 slots.
- The plugin and its resource pack are 6.1.0.

## 6.0.1 (2026-11-27)

### 🐛 Fixed
- A window opened from a command typed in the chat (or while the pause screen is open) is no longer lost: the client rejects it while the chat screen is still closing, and libcontainer 0.2.1 now opens it again about half a second later. `/inventorymonitor <name>` typed in the chat did nothing before. Requires libcontainer ^0.2.1. The resource pack version is raised to 6.0.1 with the plugin.

## 6.0.0 (2026-11-27)

### ⚠️ Breaking changes
- The whole inventory is shown on **one screen drawn by a resource pack** (JSON UI), instead of a 27-slot chest with
  five pages. The pack is bundled in the plugin, registered with
  [resourcepack-register](https://github.com/presentkim-pm/resourcepack-register) and required from players (the plugin
  sets the server's `force_resources`). Without the pack the client would only draw the first 27 of the 72 slots.
- The screen has 72 slots: hotbar, main inventory, armor, offhand, cursor (view only), a label with the name and the
  online / offline status of the player, and the ender chest. See the slot contract in the README.
- Requires [libcontainer](https://github.com/presentkim-pm/libcontainer) `0.2.0` (ranged `bind()`, resource-pack screens).
- Language keys: `chest.name.main` is renamed `monitor.title`; `chest.slot.*` and `chest.page.*` are removed;
  `monitor.label` and `monitor.status.online` / `monitor.status.offline` are added (missing keys fall back to the
  bundled English text, so copy the new keys into an edited `lang.ini`).

### 🔄 Changes
- The off-hand item of an offline player is shown and saved too.
- The pocket UI shows the screen in its container half, with the ender chest below the inventory; the classic UI keeps
  the ender chest beside it. Empty armor and offhand cells show the vanilla silhouettes.

## 5.0.0 (2026-11-27)

### ⚠️ Breaking changes
- The menu is a 27-slot chest with five pages instead of a 54-slot double chest with two pages. The vanilla chest
  screen shows at most 27 cells, and [libcontainer](https://github.com/presentkim-pm/libcontainer) (which replaces
  InvMenu) does not open double chests without a resource-pack screen. The bottom row holds the page buttons
  (previous, page indicator, next; they wrap around). Pages: inventory slots 1-18, inventory slots 19-36, armor
  (helmet, chestplate, leggings, boots) with the cursor item, ender chest slots 1-18 and 19-27.
- Language keys: `chest.name.ender` and `chest.slot.toggle.*` are removed; `chest.slot.previous`, `chest.slot.next`,
  `chest.slot.page` and `chest.page.*` are added (missing keys fall back to the bundled English text).

### 🔄 Changes
- The window is created with libcontainer instead of InvMenu (the InvMenu requirement and its inline composer package
  are removed). Armor slots still accept only the matching armor piece, and the monitor still mirrors the player in
  both directions in real time.

## 4.0.0 (2026-11-27)

The version for PocketMine-MP API 3 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/inventorymonitor/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Rewritten for [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.
- The virions `InvMenuPlus`, `SelfFactoryTrait`, `SingletonTrait`, `libcommand`, `libtranslator`, `Cert` and
  `PreventExtractTrait` are gone: the certification / encryption is dropped, and the plugin has its own `lang.ini`
  loader and a plain PocketMine `Command`. Only [muqsit/invmenu](https://github.com/Muqsit/InvMenu) is used (from
  Composer, bundled into the phar at release).
- `config.yml`: the command settings moved to `command.name`, `command.aliases` and `command.permission` (was
  `inventorymonitor.*` in `command/<lang>.yml`), and `settings.language` selects the language.
- The language files moved from `locale/<lang>.ini` to `lang/<lang>/lang.ini`. `commands.inventorymonitor.usage` was added.
- The classes were redesigned (`MonitorInstance`, `MonitorViewer`, `MonitorLayout`, ...); `OfflinePlayerInventory`
  is now a holder of the three offline `SimpleInventory`.

### 🔄 Changes
- The menu is synchronized with the monitored inventories with inventory listeners (both directions), instead of
  re-sending slots one tick after each `InventoryTransactionEvent`.
- The offline player data is read and written in the PocketMine-MP 5 layout (inventory from slot 9, armor from slot 100).
- `composer.json` added (used for development, testing and the release build); `plugin.yml` has `src-namespace-prefix`.

### 🐛 Fixes
- Armor slots of the menu accept only the matching armor piece (the server's armor slot rule), so you cannot put a
  stack of dirt on someone's head.
- A viewer opening the monitor twice, or a failed menu send, no longer leaves a stale monitor instance behind.
- The offline data is only written when something was changed.
