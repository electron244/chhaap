# Chhaap

A WordPress theme and plugin that print a poster for every post.

You write a title. The plugin reads it, picks artwork that fits the words, sets the headline in heavy type and prints the sheet in two inks. The poster becomes the post's cover, its share preview, and four ready-to-post graphics.

**[Open the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/electron244/chhaap/main/blueprint.json)** (runs a full WordPress in your browser, nothing to install, already signed in)

![The poster press on the home page](docs/press.png)

*Chhaap* (છાપ) is Gujarati for a print or an impression. The look comes from Indian street handbills: cheap coloured paper, one or two inks, type stretched to fill the sheet.

| The wall | A post |
| --- | --- |
| ![Home page wall of posters](docs/wall.png) | ![Single post in the colour of its paper](docs/post.png) |

| Every size, ready to download | Poster panel in the editor |
| --- | --- |
| ![Four poster sizes with download buttons](docs/sizes.png) | ![Poster settings in the block editor sidebar](docs/editor.png) |

## What is inside

| Part | What it does |
| --- | --- |
| `chhaap-press` | Plugin. Draws the posters, adds three blocks, an editor panel, REST routes, share tags and a WP-CLI command. |
| `chhaap-theme` | Block theme. A wall of posters on the home page, and articles that take the colour of the paper they were printed on. |
| `demo/content.xml` | Nine sample posts and an About page. |
| `blueprint.json` | Setup for the live demo. |

No build step, no npm packages, no page builder, no stock images. What is in this repository is what runs.

## How a poster is made

1. **Read the title.** Words are matched against each artwork's list in `config.php`. "Rain over the Vishwamitri" gets an umbrella. If nothing matches, the title itself is the seed, so the same post always gets the same poster.
2. **Set the type.** `Typesetter` breaks the title into lines, tries three widths of the typeface on every line and keeps the mix that fills the space best with every line the same length.
3. **Outline the letters.** `Typeface` reads the TrueType file directly, including kerning, and returns curves. The SVG has no live text, so it opens correctly in any design tool.
4. **Draw the artwork.** `Motifs` places shapes on two plates, `spot` and `key`.
5. **Print.** `Svg` and `Png` render the same two plates. The key plate is multiplied over the spot plate, which gives a third colour wherever they cross.
6. **Keep it.** `Store` saves the file in `uploads/chhaap` and prints a new one only when the post or the config changes.

## Install

Requirements: WordPress 6.7 or newer, PHP 8.0 or newer with `mbstring`. PNG files also need the `gd` extension.

1. Copy `chhaap-press` to `wp-content/plugins` and `chhaap-theme` to `wp-content/themes`.
2. Activate the **Chhaap Press** plugin, then the **Chhaap** theme.
3. Optional: import `demo/content.xml` from **Tools → Import → WordPress**.

## Configuration

### Papers, artwork and sizes

Everything about the posters is set in `chhaap-press/config.php`.

| Key | Holds | To change it |
| --- | --- | --- |
| `papers` | Six paper stocks, each with a `paper`, `key` and `spot` colour | Edit a colour, or add an entry and it appears in the editor and on the press |
| `motifs` | Eight artworks, each with the `words` that call it | Add words. A new artwork also needs a method with the same name in `includes/class-motifs.php` |
| `layouts` | Title below or above the artwork | Labels only |
| `formats` | Name, use, width and height of each size | Add an entry and it can be downloaded at once |

| Size | Pixels | Made for |
| --- | --- | --- |
| Portrait | 1080 × 1350 | Feed post, site cover |
| Square | 1080 × 1080 | Grid post |
| Story | 1080 × 1920 | Stories and status |
| Link | 1200 × 630 | Share preview |

### Per post

Open a post and find **Poster** in the sidebar. You can set a shorter headline, the artwork, the layout and the paper, or shuffle the drawing. The choices are saved in the `chhaap_design` post meta.

### Blocks

| Block | Attributes | Use |
| --- | --- | --- |
| `chhaap/poster` | `format`, `linked` | The poster of the current post. Works inside a Query Loop. |
| `chhaap/formats` | none | All sizes with PNG and SVG downloads |
| `chhaap/press` | `heading`, `title` | The live press on the home page, built on the Interactivity API |

### Filters

| Filter | Default | Changes |
| --- | --- | --- |
| `chhaap_config` | contents of `config.php` | Papers, artwork and sizes, without editing the plugin |
| `chhaap_post_types` | `array( 'post' )` | Which post types get posters. They need `custom-fields` support. |
| `chhaap_imprint` | site name | The small line at the foot of the poster |
| `chhaap_social_tags` | `true`, or `false` when Yoast SEO or Rank Math is active | Whether share tags are printed |

```php
add_filter( 'chhaap_config', function ( $config ) {
	$config['papers']['jamun'] = array(
		'label' => 'Jamun purple',
		'paper' => '#d9c8f5',
		'key'   => '#2c1152',
		'spot'  => '#f2452f',
	);
	return $config;
} );
```

### REST routes

| Route | Returns |
| --- | --- |
| `GET /wp-json/chhaap/v1/posters/{id}/{format}.{svg or png}` | The poster of a post. Add `?download=1` to save it. Drafts are visible only to people who can read them. |
| `GET /wp-json/chhaap/v1/preview?title=&motif=&paper=&layout=&format=&seed=` | An SVG for any headline. Nothing is stored. |

### WP-CLI

```bash
wp chhaap print
wp chhaap print --type=svg
```

Prints every published post in every size ahead of time.

### Theme

Colours, type sizes and spacing are in `chhaap-theme/theme.json`. The four colours are `sheet`, `ink`, `panel` and `rani`. A dark version called **Raat** is in `styles/raat.json`, and you can switch to it from **Appearance → Editor → Styles**.

Motion is in `assets/js/motion.js`: posters are pasted onto the wall with spring physics as you scroll. In browsers that support cross-page view transitions, a poster on the wall grows into the poster on its article. Both are off for visitors who ask for reduced motion.

## Folder map

```
chhaap
├── blueprint.json
├── demo
│   └── content.xml
├── docs
├── chhaap-press
│   ├── chhaap-press.php
│   ├── config.php
│   ├── uninstall.php
│   ├── blocks
│   │   ├── formats
│   │   ├── poster
│   │   └── press
│   ├── editor
│   │   └── editor.js
│   ├── fonts
│   └── includes
│       ├── class-command.php
│       ├── class-dice.php
│       ├── class-motifs.php
│       ├── class-plate.php
│       ├── class-png.php
│       ├── class-poster.php
│       ├── class-store.php
│       ├── class-svg.php
│       ├── class-typeface.php
│       ├── class-typesetter.php
│       ├── blocks.php
│       ├── design.php
│       ├── rest.php
│       └── social.php
└── chhaap-theme
    ├── functions.php
    ├── style.css
    ├── theme.json
    ├── assets
    ├── parts
    ├── styles
    └── templates
```

## Known limits

- Poster headlines are set in Latin letters. A title in Gujarati or Hindi still gets its artwork and paper, but no headline on the sheet, because those scripts need text shaping that the type engine does not do.
- Headlines longer than 16 words are cut with an ellipsis. Set a shorter one in the Poster panel.
- Posters are RGB. Convert the SVG in a design tool for CMYK printing.

## Credits

Type is [Anek](https://github.com/EkType/Anek) by Ek Type, used under the SIL Open Font License. The files in this repository are subset for size.

Built by [Zala Sidharth Sinh](https://github.com/electron244). Code is licensed under the GPL, version 2 or later.
