# Catalog images

The bundled catalog images are local WebP renditions of the Unsplash URLs already used by the original seeder. They are sample imagery, not exact photos of the dishes. Unsplash license: https://unsplash.com/license. The filename retains the source photo identifier. These identifiers had returned 404; their renditions are original generic placeholders produced for this project: `photo-1513558161293-cdae765c4b86`, `photo-1542990253-0b8be8f6b1e7`, `photo-1546793665-c74683d3f0c1`, `photo-1553909489-cd47e0ef937f`.

Existing production uploads and arbitrary DB links are not part of the source archive. Run `php artisan rich:localize-images --dry-run` on your own copy, review image rights, then run without `--dry-run` to import reachable links. Upload fixes for missing sources from the admin panel. Do not re-run the demo seeder on production just to switch image URLs.
