# Product photos

Run the database migrations task to apply 008, then open Admin → Products → an existing product. Upload a JPEG, PNG or WebP photo (up to 4 MB and 12 megapixels), save it and view the product in the shop. New products must be saved before uploading. Replace and remove use the same protected form. Use only images you have permission to publish.

The browser sends multipart form data to AdminController::productImage. AdminService rechecks administrator access and product version. ProductImage checks the content type and pixel dimensions, decodes the image and writes a fresh resized JPEG outside public/. A prepared SQL update stores its random filename. ProductImageController serves bytes only for a visible product/category or an active administrator. New files are removed on failed DB writes; replaced files are removed after successful updates. Filesystem and SQL are not one atomic transaction: an interrupted process may leave an orphan requiring maintenance.

Local storage works with the current PHP server. Deployment requires persistent writable storage, GD/fileinfo, appropriately configured upload/post limits and backups. Photos are ignored by Git and need a separate deployment/backup strategy. Supabase Storage is an alternative for a future host without persistent disk. EXIF orientation is not currently corrected automatically.

Defence: Why not trust the extension? A filename can lie; the file must decode as an allowed image. Why re-encode? It creates an image without retaining the original file contents and metadata. Why a PHP endpoint? It enforces product visibility and prevents arbitrary storage paths from becoming public URLs. Why version checks? A stale edit must not overwrite a newer product photo.

Observed tests: 19 isolated image, 55 admin and 34 catalogue checks pass. Browser multipart upload and live PostgreSQL activation remain pending.
