
$(function(){

	var API_URL = (typeof js_vars !== 'undefined' && js_vars.local___)
		? js_vars.local___.replace(/\/+$/, '') + '/api/'
		: 'api/';

	function yorum_getir(t, tn) {
		if (!t || !tn) {
			return;
		}
		var data_ = 'm_islem=yorum_getir&m=yorumlar_form&t=' + encodeURIComponent(t) + '&tn=' + encodeURIComponent(tn);
		$.ajax({
			url: API_URL,
			method: 'POST',
			data: data_,
			success: function (yaz) {
				if (yaz && $.trim(yaz) !== '' && $.trim(yaz) !== '!') {
					$('#yorumlar').hide().html(yaz).slideDown();
				}
			},
			error: function () {
				// Sessizce atla
			}
		});
	}

	var gonderilenYorumlar = [];

	function yorum_yaz() {
		var $btn = $('#yorumgonder');
		var $text = $('#yorumtext');
		if ($btn.prop('disabled') || $.trim($text.val()).length < 2) {
			return false;
		}

		var yeniYorum = $('#yorum_formu').serialize().toString();
		if (gonderilenYorumlar.includes(yeniYorum)) {
			return false;
		}

		var yorum_container = $('#yorum_formu').closest('[data-yorumt]');
		var t = yorum_container.attr('data-yorumt') || '';
		var tn = yorum_container.attr('data-yorumtn') || '';
		if (!t || !tn) {
			return false;
		}

		$btn.prop('disabled', true);
		var data_ = 'm_islem=yorum_gonder&m=yorumlar_form&t=' + encodeURIComponent(t) + '&tn=' + encodeURIComponent(tn);

		$.ajax({
			url: API_URL,
			method: 'POST',
			data: data_ + '&' + yeniYorum,
			success: function (yaz) {
				var $yorumlar = $('#yorumlar');
				if (yaz && yaz.indexOf('data-basarili="1"') !== -1) {
					gonderilenYorumlar.push(yeniYorum);
					$yorumlar.find('.y0').remove();
					$yorumlar.css('opacity', '0.4').prepend(yaz).animate({'opacity': '1'}, 600);
					$text.val('').css('opacity', '0.4').animate({'opacity': '1'}, 300);
				} else if (yaz) {
					$yorumlar.find('.y0').remove();
					$yorumlar.prepend(yaz);
					setTimeout(function () {
						$yorumlar.find('.y0').fadeOut(600, function () { $(this).remove(); });
					}, 3000);
				}
			},
			error: function () {
				$('#yorumlar').prepend('<h5 class="y0">!</h5>');
			},
			complete: function () {
				setTimeout(function () {
					$btn.prop('disabled', false);
				}, 1500);
			}
		});
		return false;
	}

	$('#yorum_formu').on('submit', function (e) {
		e.preventDefault();
		yorum_yaz();
	});

	var yorum_yazildi = false;
	function yorumlarYukleKontrol() {
		if (yorum_yazildi) {
			return;
		}
		var $element = $('#yorumlar');
		if (!$element.length) {
			return;
		}
		var _t = $element.attr('data-t');
		var _tn = $element.attr('data-tn');
		var threshold = $(window).scrollTop() + $(window).height() + 100;
		if (threshold >= $element.offset().top) {
			yorum_yazildi = true;
			yorum_getir(_t, _tn);
		}
	}

	$(window).on('scroll', yorumlarYukleKontrol);
	yorumlarYukleKontrol();

});