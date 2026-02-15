<?php
$path = (isset($_GET['path'])) ? $_GET['path'] : "";

global $SITEURL;

// Image processing function
function processImage($source, $targetFile, $options = []) {
	$compressUser = $options['compressUser'] ?? null;
	$convertToWebp = $options['webp'] ?? false;
	$originalFile = $targetFile;
	
	// Memory limit check - prevent processing very large images
	$imageInfo = @getimagesize($originalFile);
	if ($imageInfo === false) {
		return false;
	}
	
	$imageType = $imageInfo[2];
	$width = $imageInfo[0];
	$height = $imageInfo[1];
	
	// Calculate memory needed (rough estimate)
	$memoryNeeded = ($width * $height * 4 * 1.8) / 1024 / 1024; // MB
	$memoryLimit = ini_get('memory_limit');
	$memoryLimit = ($memoryLimit == -1) ? 999999 : (int)$memoryLimit;
	
	if ($memoryNeeded > ($memoryLimit * 0.6)) {
		error_log("Image too large to process: {$width}x{$height}, needs {$memoryNeeded}MB");
		return false;
	}
	
	// Only proceed if it's a supported image type
	if (!in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF])) {
		return false;
	}
	
	// Create image from source based on type
	switch($imageType) {
		case IMAGETYPE_JPEG:
			$image = @imagecreatefromjpeg($originalFile);
			break;
		case IMAGETYPE_PNG:
			$image = @imagecreatefrompng($originalFile);
			if ($image) {
				imagealphablending($image, false);
				imagesavealpha($image, true);
			}
			break;
		case IMAGETYPE_GIF:
			$image = @imagecreatefromgif($originalFile);
			break;
		default:
			return false;
	}
	
	if (!$image) return false;
	
	// RESIZE ONLY IF IMAGE IS BIGGER THAN SPECIFIED WIDTH
	if ($compressUser && $width > $compressUser) {
		$aspect = $width / $compressUser;
		$new_width = $compressUser;
		$new_height = (int)($height / $aspect);
		
		$resizedImage = imagecreatetruecolor($new_width, $new_height);
		
		if (!$resizedImage) {
			imagedestroy($image);
			return false;
		}
		
		// Preserve transparency for PNG and GIF
		if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
			imagealphablending($resizedImage, false);
			imagesavealpha($resizedImage, true);
			$transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
			imagefilledrectangle($resizedImage, 0, 0, $new_width, $new_height, $transparent);
		}
		
		imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
		imagedestroy($image);
		$image = $resizedImage;
	}
	
	// Output image
	$outputFile = $convertToWebp ? $options['webpPath'] : $targetFile;
	
	if ($convertToWebp) {
		imagepalettetotruecolor($image);
		imagealphablending($image, true);
		imagesavealpha($image, true);
		$success = imagewebp($image, $outputFile, 80);
		if ($success && $originalFile != $outputFile) {
			@unlink($originalFile);
		}
	} else {
		switch($imageType) {
			case IMAGETYPE_JPEG:
				$success = imagejpeg($image, $outputFile, 85);
				break;
			case IMAGETYPE_PNG:
				$success = imagepng($image, $outputFile, 6);
				break;
			case IMAGETYPE_GIF:
				$success = imagegif($image, $outputFile);
				break;
		}
	}
	
	imagedestroy($image);
	return $success;
}

// Error handling function
function handleUploadError($message, $isError = true) {
	global $SITEURL;
	
	$icon = $isError ? 'error.svg' : 'success.svg';
	$class = $isError ? 'error-glass' : 'success-glass';
	
	echo '<div class="'.$class.'" style="display:flex; align-items:center; justify-content:center; position:fixed; top:0; left:0; width:100%; height:100vh; background-color:rgba(0,0,0,0.9); z-index:2;">
			<div style="text-align:center">
				<img src="' . htmlspecialchars($SITEURL, ENT_QUOTES, 'UTF-8') . '/plugins/uploaderExt/img/'.$icon.'" style="width:16px; vertical-align:middle;"> 
				<h3 style="color:#fff; text-align:center; text-shadow:unset;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</h3>
			</div>
		  </div>';
	
	if ($isError) {
		echo "<meta http-equiv='refresh' content='3'>";
		die();
	}
}
?>

<script>
	if (document.querySelector(".uploadform")) {
		document.querySelector(".uploadform").outerHTML = `
	<div style="background:#182227; padding:10px; border-radius:5px; color:#fff;">
		<h3 style="color:#fff; text-shadow:0 0 0;"><?php echo i18n_r('FILE_UPLOAD'); ?></h3>

		<form action="upload.php?path=<?php echo htmlspecialchars($path, ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data">
			<div style="background:rgba(0,0,0,0.4); padding:10px; box-sizing:border-box; border:solid 1px #ddd; border-radius:5px;">
				<input type="file" name="filer[]" multiple style="width:100%; text-overflow:ellipsis; cursor: pointer;"> 
			</div>

		<?php if (@$jsonSettings[0]['resolutionOn'] !== 'true' && @$jsonSettings[0]['webp'] !== 'true') : ?>

			<div class="compress" style="background: rgba(0,0,0,0.4); width:100%; padding:10px; border:solid 1px #fff; margin:10px 0; color:#fff; box-sizing:border-box; border-radius:5px;">
		   
				<label for="compress" style="color:#fff; margin-bottom:10px; margin-top:5px; font-size:12px; "><?php echo i18n_r('uploaderExt/LANG_Resize_Image'); ?></label>
				<input type="checkbox" name="compress" style="cursor: pointer;">
				
				<input type="text" placeholder="<?php echo i18n_r('uploaderExt/LANG_Width_In_Pixels'); ?>" style="width:100%; display:block; margin:10px 0; padding:5px; box-sizing:border-box; cursor: pointer;" name="compressvalue">

			</div>

			<div class="webp" style="background: rgba(0,0,0,0.4); width:100%; padding:10px; border:solid 1px #fff; margin:10px 0; color:#fff; box-sizing:border-box; border-radius:5px;">

				<label>
					<input type="checkbox" name="webp" value="yes" style="cursor: pointer;"> <span style="color:#fff; margin-bottom:10px; margin-top:5px; font-size:12px;">Webp Convert?</span>
				</label>

			</div>

		<?php else : ?>

		<?php if (@$jsonSettings[0]['resolutionOn'] == 'true') : ?>
		
			<div class="compress" style="display:none; background: rgba(0,0,0,0.4); width:100%; padding:10px; border:solid 1px #fff; margin:10px 0; color:#fff; box-sizing:border-box; border-radius:5px; ">
		   
				<label for="compress" style="color:#fff; margin-bottom:10px; margin-top:5px; sfont-size:11px;"><?php echo i18n_r('uploaderExt/LANG_Resize_Image'); ?> </label>
				<input type="checkbox" name="compress" style="cursor: pointer;" checked>
				
				<input type="text" placeholder="<?php echo i18n_r('uploaderExt/LANG_Width_In_Pixels'); ?>" style="width:100%; display:block; margin:10px 0; padding:5px; box-sizing:border-box;" value="<?php echo htmlspecialchars(@$jsonSettings[0]['resolutionWidth'], ENT_QUOTES, 'UTF-8'); ?>" name="compressvalue">

			 </div>

		<?php endif; ?>

		<?php if (@$jsonSettings[0]['webp'] == 'true') : ?>
			<div class="webp" style="display:none; background: rgba(0,0,0,0.4); width:100%; padding:10px; border:solid 1px #fff; margin:10px 0; color:#fff; box-sizing:border-box; border-radius:5px;">
				<label>
					<input type="checkbox" checked name="webp" value="yes" style="cursor: pointer;"> <span style="color:#fff; margin-bottom:10px; margin-top:5px; font-size:12px; cursor: pointer;">Webp Convert?</span>
				</label>
			</div>
		<?php endif; ?>

		<?php endif; ?>

			<input type="submit" style="width:100%; height:40px; border:none; color:#fff;border-radius:5px; border:none; background:#CF3805; margin-top:10px; cursor: pointer;" value="<?php i18n('UPLOAD'); ?>" name="fileUploader">
		</form>
	</div>`;
	}
</script>

<?php

$ds   = DIRECTORY_SEPARATOR;
$path = (isset($_GET['path'])) ? $_GET['path'] : "";

// SECURITY FIX: Sanitize path to prevent directory traversal
$path = str_replace(['..', '\\', "\0"], '', $path);
$path = trim($path, '/');

$storeFolder = '../data/uploads/' . $path;

// Plugin configuration
$pluginConfig = [
	'max_file_size' => 10 * 1024 * 1024, // 10MB
	'upload_path' => '../data/uploads/'
];

if (isset($_POST['fileUploader'])) {

	if (!empty($_FILES)) {

		$ds   = DIRECTORY_SEPARATOR;
		$path = (isset($_GET['path'])) ? $_GET['path'] : "";
		
		// SECURITY FIX: Sanitize path to prevent directory traversal
		$path = str_replace(['..', '\\', "\0"], '', $path);
		$path = trim($path, '/');
		
		$storeFolder = '../data/uploads/' . $path . '/';
		$count = 0;

		foreach ($_FILES['filer']['tmp_name'] as $key => $tmp_name) {

			$tempFile = $_FILES['filer']['tmp_name'][$count];
			$basename = basename($_FILES['filer']['name'][$count]);
			
			// SECURITY FIX: Check if file was actually uploaded
			if (!is_uploaded_file($tempFile)) {
				$count++;
				continue;
			}
			
			$fileinfo = finfo_open(FILEINFO_MIME_TYPE);
			$filetype = finfo_file($fileinfo, $tempFile);
			finfo_close($fileinfo);

			$allowedTypes = [
				'audio/aac' => 'aac',
				'application/x-abiword' => 'aac',
				'application/x-freearc' => 'arc',
				'image/avif' => 'avif',
				'video/x-msvideo' => 'avi',
				'application/vnd.amazon.ebook' => 'azw',
				'image/bmp' => 'bmp',
				'text/css' => 'css',
				'text/csv' => 'csv',
				'application/msword' => 'doc',
				'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
				'application/vnd.ms-fontobject' => 'eot',
				'application/gzip' => 'gz',
				'image/gif' => 'gif',
				'image/vnd.microsoft.icon' => 'ico',
				'image/jpeg' => 'jpg',
				'image/jpeg' => 'jpeg',
				'audio/mpeg' => 'mp3',
				'video/mp4' => 'mp4',
				'video/mpeg' => 'mpeg',
				'application/vnd.oasis.opendocument.presentation' => 'odp',
				'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
				'application/vnd.oasis.opendocument.text' => 'odt',
				'audio/ogg' => 'ogg',
				'video/ogg' => 'ogv',
				'application/ogg' => 'ogx',
				'audio/opus' => 'opus',
				'font/otf' => 'otf',
				'image/png' => 'png',
				'application/pdf' => 'pdf',
				'application/vnd.ms-powerpoint' => 'ppt',
				'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
				'application/vnd.rar' => 'rar',
				'application/rtf' => 'rtf',
				'image/svg+xml' => 'svg',
				'application/x-tar' => 'tar',
				'image/tiff' => 'tif',
				'image/tiff' => 'tiff',
				'font/ttf' => 'ttf',
				'text/plain' => 'txt',
				'audio/wav' => 'wav',
				'audio/webm' => 'weba',
				'audio/webm' => 'webm',
				'image/webp' => 'webp',
				'font/woff' => 'woff',
				'font/woff2' => 'woff2',
				'application/zip' => 'zip',
				'video/3gpp' => '3gp',
				'application/x-7z-compressed' => '7z',
				'video/quicktime' => 'mov',
			];

			// Check file support
			if (!isset($allowedTypes[$filetype])) {
				handleUploadError(i18n_r('uploaderExt/LANG_Unsupported_File'));
			}
			
			$extension = $allowedTypes[$filetype];
			
			// SECURITY FIX: Validate that the file extension matches what we expect
			$uploadedExtension = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
			if (!empty($uploadedExtension) && $uploadedExtension !== $extension) {
				// Allow jpeg/jpg mismatch
				if (!($extension === 'jpg' && $uploadedExtension === 'jpeg') && 
				    !($extension === 'jpeg' && $uploadedExtension === 'jpg')) {
					handleUploadError('File extension does not match file type');
				}
			}

			# Check file size
			if ($_FILES['filer']['size'][$count] > $pluginConfig['max_file_size']) {
				handleUploadError('File size too large. Maximum allowed: 10MB');
			}

			$targetPath = $storeFolder;
			
			// Check space and sanitize filename
			$targetNameWithoutSpace = pathinfo($_FILES['filer']['name'][$count])['filename'];
			$targetNameWithoutSpace  = strtolower($targetNameWithoutSpace);
			$targetNameWithoutSpace  = str_replace(' ', '-', $targetNameWithoutSpace);
			$targetNameWithoutSpace  = preg_replace('/[^0-9a-z\-]+/', '', $targetNameWithoutSpace);
			$targetNameWithoutSpace  = preg_replace('/[\-]+/', '-', $targetNameWithoutSpace);
			$targetNameWithoutSpace = trim($targetNameWithoutSpace, '-');

			$name = pathinfo($targetNameWithoutSpace, PATHINFO_FILENAME);
			$targetFile = $targetPath . $name . '.' . $extension;
			$targetFileP = $targetPath . $name . '.webp';

			// SECURITY FIX: Use uniqid() instead of rand() for better collision handling
			if (file_exists($targetFile)) {
				$name = pathinfo($targetNameWithoutSpace, PATHINFO_FILENAME);
				$targetFile = $targetPath . $name . '-' . uniqid() . '.' . $extension;
			}

			if (file_exists($targetFileP)) {
				$name = pathinfo($targetNameWithoutSpace, PATHINFO_FILENAME);
				$targetFileP = $targetPath . $name . '-' . uniqid() . '.webp';
			}

			# Upload files
			if (!move_uploaded_file($tempFile, $targetFile)) {
				handleUploadError('Failed to save uploaded file');
			}

			# Process image if compression or webp conversion is requested
			if (isset($_POST['compress']) || isset($_POST['webp'])) {
				$compressUser = isset($_POST['compressvalue']) && is_numeric($_POST['compressvalue']) 
					? (int)$_POST['compressvalue'] 
					: null;
				$convertToWebp = isset($_POST['webp']);
				
				$options = [
					'compressUser' => $compressUser,
					'webp' => $convertToWebp,
					'webpPath' => $targetFileP
				];
				
				processImage($targetFile, $targetFile, $options);
			}

			$count = $count + 1;
		};
	};

	echo '
	<div class="updated" style="display: block !important; grid-column:1/3">
		<p><img src="' . htmlspecialchars($SITEURL, ENT_QUOTES, 'UTF-8') . '/plugins/uploaderExt/img/success.svg" style="width:16px; vertical-align:middle;"> ' . htmlspecialchars(i18n_r('FILE_SUCCESS_MSG'), ENT_QUOTES, 'UTF-8') . '</p>
	</div>';

	echo '<script>document.querySelector(".bodycontent").prepend(document.querySelector(".updated"))</script>';

	echo ("<meta http-equiv='refresh' content='3'>");
}

?>
