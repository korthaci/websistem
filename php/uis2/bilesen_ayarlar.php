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

if (!$db_bilesen) {
	return;
}

// 1. Öncelik bilesen.ayarlar (DB JSON); config.json şema ve NULL fallback olarak kullanılır
$json_dosya  = BILESEN_DIR . '/' . $db_bilesen->url . '/config.json';
$json_decode = [];
$sema_ok     = false;

if (is_file($json_dosya)) {
	$json_data = file_get_contents($json_dosya);
	$decoded   = json_decode((string) $json_data, true);
	if (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) {
		$json_decode = $decoded;
		$sema_ok     = true;
	}
}

$db_ayar_var   = ($db_bilesen->ayarlar !== null && trim((string) $db_bilesen->ayarlar) !== '');
$db_tam_nesne  = false;
if ($db_ayar_var) {
	$db_ayar = json_decode((string) $db_bilesen->ayarlar, true);
	if (is_array($db_ayar) && json_last_error() === JSON_ERROR_NONE) {
		$sema_ok = true;
		foreach ($db_ayar as $k => $v) {
			if (is_array($v)) {
				$db_tam_nesne = true;
				if (isset($json_decode[$k]) && is_array($json_decode[$k])) {
					$json_decode[$k] = array_merge($json_decode[$k], $v);
				} else {
					$json_decode[$k] = $v;
				}
				$json_decode[$k]['deger'] = (string) ($json_decode[$k]['deger'] ?? '');
			} elseif (isset($json_decode[$k]) && is_array($json_decode[$k])) {
				$json_decode[$k]['deger'] = (string) ($v ?? '');
			} elseif (is_scalar($v) || $v === null) {
				$json_decode[$k] = [
					'adi'      => (string) $k,
					'deger'    => (string) ($v ?? ''),
					'aciklama' => '',
				];
			}
		}
	}
}

if (!$sema_ok) {
	echo is_file($json_dosya) ? '!json' : yc("Config dosyası bulunamadı.");
	return;
}

// 2. Form kaydı (açık + kapalı tüm gruplardaki alanlar ve metadata korunur)
if (isset($_POST['kaydet'])) {
	$degisiklik_var = false;
	$kaydedilecek   = [];

	foreach ($json_decode as $key => $value) {
		if (!is_array($value)) {
			continue;
		}
		if (set_dolu('_hash_' . $key, 'p') && empty($_POST[$key])) {
			$_POST[$key] = sifre_ac($_POST['_hash_' . $key]);
			unset($_POST['_hash_' . $key]);
		}
		if (isset($_POST[$key])) {
			if ($_POST[$key] === 'sil') {
				$_POST[$key] = '';
			}
			$yeniDeger = z($_POST[$key]);
			if (($json_decode[$key]['deger'] ?? '') != $yeniDeger) {
				$json_decode[$key]['deger'] = $yeniDeger;
				$degisiklik_var = true;
			}
		}

		// DB tam nesne formatı tutuyorsa adi/aciklama/max/grup metadata'sını koru; düz key=>val ise değeri yaz
		$kaydedilecek[$key] = $db_tam_nesne
			? $json_decode[$key]
			: (string) ($json_decode[$key]['deger'] ?? '');
	}

	if (($degisiklik_var || !$db_ayar_var) && $bo_->kaydet($db_bilesen->url, $kaydedilecek)) {
		$db_ayar_var = true;
		echo '<div class="uis-ayar-bildirim uis-ayar-ok">' . yc("Değişiklik kaydedildi") . '</div>';
	} else {
		echo '<div class="uis-ayar-bildirim uis-ayar-bilgi">' . yc("Değişiklik yapılmadı") . '</div>';
	}
}

// 3. Alanları opsiyonel "grup" anahtarına göre ayır (düz JSON korunur)
$genel_alanlar  = [];
$gruplu_alanlar = [];

foreach ($json_decode as $key => $value) {
	if (!is_array($value)) {
		continue;
	}
	$grup = isset($value['grup']) ? trim((string) $value['grup']) : '';
	if ($grup === '') {
		$genel_alanlar[$key] = $value;
	} else {
		$gruplu_alanlar[$grup][$key] = $value;
	}
}

$grup_etiket_hazirla = static function (string $grup): string {
	return mb_convert_case(str_replace(['_', '-'], ' ', trim($grup)), MB_CASE_TITLE, 'UTF-8');
};

$satir_yaz = static function (string $key, array $value): string {
	$inputname       = z($key);
	$adi             = isset($value['adi']) ? html_d((string) $value['adi']) : $inputname;
	$deger           = isset($value['deger']) ? html_d((string) $value['deger']) : '';
	$aciklama        = isset($value['aciklama']) ? z((string) $value['aciklama']) : '';
	$maxAttr         = isset($value['max']) && is_numeric($value['max']) ? ' maxlength="' . (int) $value['max'] . '"' : '';
	$inputtype       = strpos((string) ($value['adi'] ?? ''), '(p)') !== false ? 'password' : 'text';
	$inputtype_value = $inputtype === 'password' ? '' : $deger;
	$hidden_input    = $inputtype === 'password' ? '<input type="hidden" name="_hash_' . $inputname . '" value="' . sifrele($deger) . '"/>' : '';
	$autocomplete    = $inputtype === 'password' ? ' autocomplete="new-password"' : '';
	$placeholder_adi = $inputtype === 'password' ? '••••••••' : $adi;

	return '
	<tr title="' . $inputname . '">
		<td>' . $adi . ':</td>
		<td class="g_350_">
			<div class="prelative">
				<div class="text_password_text">
					<input type="' . $inputtype . '" name="' . $inputname . '" placeholder="' . $placeholder_adi . '" value="' . $inputtype_value . '" class="g_95__ ws_input" data-inputn=""' . $maxAttr . $autocomplete . ' />
				</div>' . $hidden_input . '
			</div>
		</td>
		<td>' . $aciklama . '</td>
	</tr>';
};

echo '
<form action="" method="POST" autocomplete="off">
<table class="tablo2"><thead><tr>
<td>·' . yc("Genel Ayarlar") . '·</td>
<td class="g_350_">' . yc("Değer") . '·</td>
<td><input class="f_r uis-me-1 uis-btn uis-btn-sm uis-btn-warning" type="submit" name="kaydet" value="' . yc("Kaydet") . '"/></td>
</tr></thead><tbody>';

foreach ($genel_alanlar as $key => $value) {
	echo $satir_yaz($key, $value);
}

echo '</tbody></table>';

// Gruplu Ayarlar (varsayılan kapalı akordeonlar; form submit sırasında tüm inputlar gönderilir)
foreach ($gruplu_alanlar as $grupAdi => $alanlar) {
	$grupBaslik = hs($grup_etiket_hazirla($grupAdi));
	$grupKod    = hs($grupAdi);
	$adet       = count($alanlar);

	echo '
	<details class="uis-ayar-grup" data-grup="' . $grupKod . '">
	<summary class="uis-ayar-grup-baslik">
	<span class="uis-ayar-grup-sol"><span class="uis-ayar-grup-ok">&#9656;</span><span>' . $grupBaslik . '</span><span class="uis-ayar-grup-kod">(' . $grupKod . ')</span></span>
	<span class="uis-ayar-grup-sayi">' . $adet . ' ' . yc("ayar") . '</span>
	</summary>
	<div class="uis-ayar-grup-icerik"><table class="tablo2"><tbody>';
	foreach ($alanlar as $key => $value) {
		echo $satir_yaz($key, $value);
	}
	echo '
	</tbody></table></div>
	</details>';
}

echo '</form>';
