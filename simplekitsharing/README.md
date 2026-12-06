# Simple Kit Sharing

This plugin has a very specific function: to adjust the icon displayed in browser tabs when your pages are shown, as well as to define the text and image used when someone shares a page from your website on a social network or messaging app. The configuration is simple and can be done both globally and per page/post.

## Highlights

- Quick sharing information setup.
- Global and individual page setup.

## How the plugin works

After activating the plugin, open **SK Sharing > Global** to configure the default icon (favicon), share text, share image, article tags and the optional Twitter/X account written to `twitter:site`.

<img width="1920" height="973" alt="share01" src="https://github.com/user-attachments/assets/bff313ba-79f7-48ac-9156-a88dc7d0919f" />

Per post/page overrides are edited in the editor itself:

- **Block editor:** open the **Sharing** panel in the document sidebar and use the image controls to pick the icon and the share image (the attachment ID is stored, so the front end can emit the right size).
- **Classic editor:** use the **Simple Kit Sharing** box below the content.

Any value set here overrides the global default; empty fields fall back to it.

<img width="1920" height="973" alt="share02" src="https://github.com/user-attachments/assets/fb6f7205-2e89-4871-ab1a-6d99c885c283" />

## Frequently asked questions

**What are the best image formats for icons and sharing?**

Icons work best with 512x512 pixel PNG images, which can contain transparency. The recommended format for sharing images is 1200x630 pixel JPEGs with a quality of around 60%.