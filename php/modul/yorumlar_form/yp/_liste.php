<?php if ( ! defined('otoban')) exit('Vad.');
if (!syetki("2")) {
	return;
}

echo '<h3>'.yc("Yorumlar").'</h3>';

try {
	$stmt_check = $pdo->prepare("SHOW TABLES LIKE '{$do_}yorumlar'");
	$stmt_check->execute();
	$table_exists = $stmt_check->fetchColumn();
	if (!$table_exists) {
		echo yc("Yorumlar tablosu bulunamadı.");
		return;
	}
} catch (PDOException $e) {
	echo yc("Yorumlar tablosu bulunamadı.");
	return;
}

$siralama = new siralama(2000);
$yorum_sayisi = $pdo_db->var("SELECT COUNT(no) FROM {$do_}yorumlar WHERE no > 0 AND tablo != '' AND tablo IS NOT NULL");
$siralama->limit_sira_ = ceil($yorum_sayisi / $siralama->limit2_bu);

try {
	$limit1 = intval($siralama->limit1);
	$limit2 = intval($siralama->limit2_bu);
	$stmt = $pdo->prepare("SELECT no, uye_no, tablo, tablo_no, yorum_no, adi_soyadi, email_adresi, mesaj, tarih, ip, yayin
	        FROM {$do_}yorumlar
	        WHERE no > 0 AND tablo != '' AND tablo IS NOT NULL
	        ORDER BY no DESC
	        LIMIT $limit1, $limit2");
	$stmt->execute();
	$yorumlar = $stmt->fetchAll(PDO::FETCH_OBJ);
} catch (PDOException $e) {
	error_log('PDO error in yorumlar _liste: ' . $e->getMessage());
	$yorumlar = [];
}

if (!empty($yorumlar)) {

	echo '
	<table id="ts_" class="yazi1 tablo2"><thead>
	<tr>
	<th class="g_30_">'.$yorum_sayisi.'</th>
	<th>'.yc("link").'</th>
	<th>'.yc("Adı Soyadı").'</th>
	<th>'.yc("Email").'</th>
	<th>'.yc("Yorum").'</th>
	<th>'.yc("Tarih").'</th>
	<th class="g_20_">'.yc("Yayın").'</th>
	<th class="g_20_">'.yc("Sil").'</th></tr>
	</thead><tbody>';

	$tabloVarMi = [];
	foreach ($yorumlar as $s) {
		$tablo = (string) ($s->tablo ?? '');
		$tablo_b = false;

		if (preg_match('/^[a-zA-Z0-9_]+$/', $tablo)) {
			if (!array_key_exists($tablo, $tabloVarMi)) {
				try {
					$stmt_t = $pdo->prepare("SHOW TABLES LIKE :tablo_adi");
					$stmt_t->execute([':tablo_adi' => $do_ . $tablo]);
					$tabloVarMi[$tablo] = (bool) $stmt_t->fetchColumn();
				} catch (PDOException $e) {
					$tabloVarMi[$tablo] = false;
				}
			}
			if ($tabloVarMi[$tablo]) {
				try {
					$stmt_tablo = $pdo->prepare("SELECT adi FROM {$do_}{$tablo} WHERE no = :tablo_no");
					$stmt_tablo->execute([':tablo_no' => (int) $s->tablo_no]);
					$tablo_b = $stmt_tablo->fetch(PDO::FETCH_OBJ);
				} catch (PDOException $e) {
					error_log('PDO error fetching related table name in yorumlar _liste: ' . $e->getMessage());
					$tablo_b = false;
				}
			}
		}

		$kayitEtiketi = ($tablo_b && !empty($tablo_b->adi))
			? hs($tablo_b->adi) . ' (' . hs($tablo) . ')'
			: yc("Silinmiş kayıt") . ' (' . hs($tablo) . ' #' . (int) $s->tablo_no . ')';
		$mesajTemiz = nl2br(hs(preg_replace('#<br\s*/?>#i', "\n", (string) ($s->mesaj ?? ''))));

		echo '
			<tr>
			<td>' . (int) $s->no . '</td>
			<td class="yazi1">' . $kayitEtiketi . '</td>
			<td class="yazi1">' . hs($s->adi_soyadi ?? '') . '</td>
			<td class="yazi1">' . hs($s->email_adresi ?? '') . '</td>
			<td class="yazi1">' . $mesajTemiz . '</td>
			<td class="yazi1">' . tarih_dt($s->tarih) . '</td>
			<td><span class="db01 ok' . (int) $s->yayin . '" data-nta="' . sifrele((int) $s->no . ',,yorumlar,,yayin') . '">' . (int) $s->yayin . '</span></td>
			<td><span class="sil" data-nt="' . sifrele((int) $s->no . ',,yorumlar') . '" data-sil="0"> </span></td>
			</tr>';
	}
	echo '</tbody></table>';

	echo $siralama->siralama_yaz();

} else {
	echo '<br><div class="yazi3">'.yc("Yorum bulunmamaktadır.").'</div><br>';
}
