
$(function(){

	var API_URL = (typeof js_vars !== 'undefined' && js_vars.local___)
		? js_vars.local___.replace(/\/+$/, '') + '/api/'
		: 'api/';

	var gonderilenYorumlar = [];

	function yorum_yaz() {
		var $form = $('#yorum_formu_genel');
		var $btn = $('#yorumgonder_genel');
		var $text = $('#yorumtext_genel');
		if ($btn.prop('disabled') || $.trim($text.val()).length < 2) {
			return false;
		}

		var yeniYorum = $form.serialize().toString();
		if (gonderilenYorumlar.includes(yeniYorum)) {
			return false;
		}

		$btn.prop('disabled', true);
		var data_ = 'm_islem=yorum_gonder&m=yorumlar_genel';

		$.ajax({
			url: API_URL,
			method: 'POST',
			data: data_ + '&' + yeniYorum,
			success: function (yaz) {
				$form.prev('.yorum_genel_uyari').remove();
				if (yaz && yaz.indexOf('data-basarili="1"') !== -1) {
					gonderilenYorumlar.push(yeniYorum);
					$form.before('<div class="yorum_genel_uyari">' + yaz + '</div>');
					$text.val('');
					$form.hide(400);
				} else if (yaz) {
					var $uyari = $('<div class="yorum_genel_uyari">' + yaz + '</div>');
					$form.before($uyari);
					setTimeout(function () {
						$uyari.fadeOut(600, function () { $(this).remove(); });
					}, 3000);
				}
			},
			error: function () {
				$form.prev('.yorum_genel_uyari').remove();
				$form.before('<div class="yorum_genel_uyari"><h5 class="y0">!</h5></div>');
			},
			complete: function () {
				setTimeout(function () {
					$btn.prop('disabled', false);
				}, 1500);
			}
		});
		return false;
	}

	$('#yorum_formu_genel').on('submit', function (e) {
		e.preventDefault();
		yorum_yaz();
	});

});