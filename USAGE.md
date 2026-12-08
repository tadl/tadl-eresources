# TADL EResources user guide

Use a Resource for a database, streaming service, digital collection, or other online resource. Each entry has its own page on your library’s site and a link to the provider.

## Add a resource

1. Open **Resources → Add Resource** in WordPress.
2. Enter the resource name as the title. In the main editor, write a description that tells visitors what they will find and how they can access it. For example, mention if a library card is required or if the service is available only in the library.
3. In the **Resource link** panel, paste the full destination into **Destination URL**. Use the public link you would give a patron, including the library’s sign-in or proxy URL when appropriate. If the provider button needs its own wording, enter **Link text**, such as `Available in library only`.
4. Choose **Set featured image** to upload a logo or select an image from the Media Library. Describe information the image adds in its alternative text. Leave the alternative text empty for decoration or a logo that repeats the resource title.
5. Preview the entry, then choose **Publish**. Use link text that identifies the destination when read by itself. If you leave it blank, the link includes the resource title, for example **Open Local History Atlas**.

To change a description, image, destination, or link text, open the entry under **Resources**, edit it, and select **Update**. To remove a destination link, clear **Destination URL** and save.

## Tag resources for a view

1. Open a resource and use **Resource Tags** in the editor sidebar to add a tag, such as **Local History**. Save the resource. Apply the same tag to each resource you want in the view. You can manage tags and find their slugs under **Resources → Resource Tags**.
2. In a view, choose **WordPress content** as the source and **Resources** as the content type.
3. Under **Taxonomy**, choose **Resource Tags**. In **Term slug**, select the matching suggestion or enter the slug, such as `local-history`. Save the view.

The list or grid will update as you add or remove that tag on published resources.

## Show resources together

In the **Resources** list, use **View Resources** to open the public archive. The active theme controls how that archive looks.

With TADL Views 0.3.0 or later, choose **Views → Add New View → WordPress content → Resources** and select **Grid**. In **Fields**, add **Featured image** and **Destination URL**. On Destination URL, set **Format → Button** and **Use for link text → Item title**. Each card now shows the resource's logo and a button labeled with its name that opens the provider. To use each entry’s own **Link text**, choose **Use for link text → Resource link text**. The item title provides the caption when that resource’s link text is blank. Add **Excerpt** if you want a short description too.

For a curated homepage section, choose **Hand-picked items** and arrange the resources in the order visitors should see them. [Featured Resources walkthrough](https://github.com/tadl/tadl-views/blob/main/USAGE.md#build-a-featured-resources-grid-with-provider-buttons)

## Install and update

Install and activate [TADL Site Versions](https://wordpress.tools.tadl.org/plugins/tadl-site-versions) before installing or updating TADL EResources. TADL EResources requires WordPress 6.5 or later.

Download the published TADL EResources ZIP from the catalog. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, then choose **Install Now** and **Activate Plugin**.

To check for a new version, use **Dashboard → Updates → Check again**. To enable automatic updates, open **Plugins → Installed Plugins** and select **Enable auto-updates** beside TADL EResources.
