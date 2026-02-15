<h3><?php echo i18n_r('uploaderExt/LANG_Settings'); ?></h3>

<form method="post" action="#">

	<div class="compress">
		<label style="background: #000;display: flex;justify-content: space-between; color:#fff;padding: 10px;box-sizing: border-box;">
			<?php echo i18n_r('uploaderExt/LANG_Turn_On'); ?>
			<input style="cursor: pointer;" type="checkbox" name="resolution" value="true" <?php echo (@$jsonSettings[0]['resolutionOn'] == 'true' ? 'checked' : ''); ?>>
		</label>

		<label style="background: #fafafa;border:solid 1px #ddd;display: flex;justify-content: space-between; color:#111;padding: 10px;box-sizing: border-box;margin-top:10px;">
			<?php echo i18n_r('uploaderExt/LANG_Resize_Image_by_Width'); ?>
		</label>

		<input type="text" pattern="[0-9]+" placeholder="<?php echo i18n_r('uploaderExt/LANG_Width_In_Pixels'); ?>" style="width:100%; padding:10px; box-sizing: border-box; margin:10px 0;" name="resolutionwidth" <?php echo (@$jsonSettings[0]['resolutionWidth'] !== '' ? "value='" . @$jsonSettings[0]['resolutionWidth'] . "'" : '') ?>>
	</div>

	<div class="webp">
		<label style="background: #000;display: flex;justify-content: space-between; color:#fff;padding: 10px;box-sizing: border-box;">
			<?php echo i18n_r('uploaderExt/LANG_WEBPON'); ?>
			<input style="cursor: pointer;" type="checkbox" name="webp" value="true" <?php echo (@$jsonSettings[0]['webp'] == 'true' ? 'checked' : ''); ?>>
		</label>
	</div>

	<br>

	<input value="<?php echo i18n_r('BTN_SAVESETTINGS'); ?>" type="submit" style="padding: 10px 15px; background: #4CAF50; border-radius:5px; border:none; color: #fff; cursor: pointer;" name="saveSettingsEXT">
</form>

<div id="paypal" style="margin-top:10px; background: #fafafa; border:solid 1px #ddd; padding: 10px;box-sizing: border-box; text-align: center;">
	<p style="margin-bottom:10px;"><?php echo i18n_r('uploaderExt/LANG_PayPal'); ?> </p>
	<a href="https://www.paypal.com/donate/?hosted_button_id=TW6PXVCTM5A72"><img alt="" border="0" src="https://www.paypalobjects.com/en_US/i/btn/btn_donate_LG.gif" /></a>
</div>

<?php
if (isset($_POST['saveSettingsEXT'])) {

	$resolutionOn = $_POST['resolution'] ?? '';
	$resolutionWidth = $_POST['resolutionwidth'] ?? '';
	$webP = $_POST['webp'] ?? '';

	$folderUploader = GSDATAOTHERPATH.'UploaderExt/';

	if(!file_exists($folderUploader)){
		mkdir($folderUploader,0755);
		file_put_contents($folderUploader.'.htaccess','Deny from all');
	};

	$settings = [];
	array_push($settings, array('resolutionOn' => $resolutionOn, 'resolutionWidth' => $resolutionWidth, 'webp' => $webP));

	$js = json_encode($settings, true);

	file_put_contents($folderUploader.'settings.json', $js);
 	echo ("<meta http-equiv='refresh' content='0'>");
}; ?>