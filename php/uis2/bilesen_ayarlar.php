<?php if ( ! defined('otoban')) exit('Vad.');

if (!syetki([2])) {
	return;
}

try {
	$sql = "SELECT url, adi, ayarlar FROM {$do_}bilesen WHERE yayin=1 AND no=:no";
	$stmt = $pdo->prepare($sql);
	$stmt->bindParam(':no', $n, PDO::PARAM_INT);
	$stmt->execute();
	$db_bilesen = $stmt->fetch(PDO::FETCH_OBJ);
} catch (PDOException $e) {
	error_log('PDO error in bilesen_ayarlar.php: ' . $e->getMessage());
	$db_bilesen = false;
}

if ($db_bilesen) {
	$json_dosya = BILESEN_DIR . '/' . $db_bilesen->url . '/config.json';
	if (file_exists($json_dosya)) {
		$json_data = file_get_contents($json_dosya);
		$json_decode = json_decode($json_data, true);
		if ($json_decode !== null && json_last_error() === JSON_ERROR_NONE) {
			$db_ayar_var = ($db_bilesen->ayarlar !== null && trim((string) $db_bilesen->ayarlar) !== '');
			if ($db_ayar_var) {
				$db_ayar = json_decode((string) $db_bilesen->ayarlar, true);
				if (is_array($db_ayar) && json_last_error() === JSON_ERROR_NONE) {
					foreach ($db_ayar as $k => $v) {
						if (isset($json_decode[$k]) && is_array($json_decode[$k])) {
							$json_decode[$k]['deger'] = (string) $v;
						}
					}
				}
			}

			if (isset($_POST['kaydet'])) {
				$degisiklik_var = false;
				$kaydedilecek = [];
				foreach ($json_decode as $key => $value) {
					if (!is_array($value)) {
						continue;
					}
					if (set_dolu('_hash_'.$key, 'p') && empty($_POST[$key])) {
						$_POST[$key] = sifre_ac($_POST['_hash_'.$key]);
						unset($_POST['_hash_'.$key]);
					}
					if (isset($_POST[$key])) {
						if ($_POST[$key]==='sil'){
							$_POST[$key] = '';
						}
						$yeniDeger = z($_POST[$key]);
						if (($json_decode[$key]['deger'] ?? '') != $yeniDeger) {
							$json_decode[$key]['deger'] = $yeniDeger;
							$degisiklik_var = true;
						}
					}
					$kaydedilecek[$key] = (string) ($json_decode[$key]['deger'] ?? '');
				}
				if (($degisiklik_var || !$db_ayar_var) && $bo_->kaydet($db_bilesen->url, $kaydedilecek)) {
					$db_ayar_var = true;
					echo yc("Değişiklik kaydedildi");
				} else {
					echo yc("Değişiklik yapılmadı");
				}
			}
			echo '<form action="" method="POST" autocomplete="off">';
			echo '<table class="yazi1"><thead><tr><td>·Özellik·</td><td class="g_350_">'.yc("Değer").'·</td><td><input class="f_r uis-me-1 uis-btn uis-btn-sm uis-btn-warning" type="submit" name="kaydet" value="'.yc("Kaydet").'"/></td></tr></thead><tbody>';
			
			foreach ($json_decode as $key => $value) {
				if (is_array($value)) {
					$inputname	= isset($key) ? z($key) : '';
					$adi		= isset($value['adi']) ? html_d($value['adi']) : '';
					$deger		= isset($value['deger']) ? html_d($value['deger']) : '';
					$aciklama	= isset($value['aciklama']) ? z($value['aciklama']) : '';

					$inputtype = strpos($value['adi'], '(p)') !== false ? 'password' : 'text';
					$inputtype_value = $inputtype=='password' ? '' : $deger;
					$hidden_input = $inputtype=='password' ? '<input type="hidden" name="_hash_'.$inputname.'" value="'.sifrele($deger).'"/>' : '';
					$autocomplete = $inputtype=='password' ? ' autocomplete="new-password"':'';
					$placeholder_adi = $inputtype=='password' ? '••••••••': $adi;

					echo '
					<tr title="'.$inputname.'">
					<td>'.$adi.':</td>
					<td>
					<div class="prelative">
						<div class="text_password_text">
							<input type="'.$inputtype.'" name="'.$inputname.'" placeholder="'.$placeholder_adi.'" value="'.$inputtype_value.'" class="g_95__ i2" data-inputn=""'.$autocomplete.' />
						</div>'.$hidden_input.'
					</div>
					</td>
					<td>'.$aciklama.'</td>
					</tr>';
				}
			}
			echo '</tbody></table>';
			echo '</form>';
		} else {
			echo '!json';
		}
	} else {
		echo yc("Config dosyası bulunamadı.");
	}
}
