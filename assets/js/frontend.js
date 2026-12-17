(function ($) {
	'use strict';

	function getConfig($studio) {
		var config = $studio.data('issConfig');
		var raw;

		if (!config) {
			raw = $studio.attr('data-iss-config');
			if (raw) {
				try {
					config = JSON.parse(raw);
				} catch (error) {
					config = {};
				}
			} else {
				config = {};
			}

			config = $.extend(true, {
				ajaxUrl: window.ajaxurl || '',
				currencySymbol: '$',
				buttonText: 'Add to cart',
				allowedTypes: [],
				maxUploadMb: 25,
				productMode: 'size_only',
				shapes: {},
				sizes: [],
				quantities: [],
				pricing: {},
				allowsCustomSize: false,
				customSizeLabel: '',
				i18n: {
					adding: 'Adding...',
					uploadRequired: 'Please upload artwork before adding to cart.',
					addSuccess: 'Item added to cart.',
					previewImage: 'Live preview is available for image uploads only.',
					customSizeHint: 'Enter your custom dimensions below.'
				}
			}, config);

			$studio.data('issConfig', config);
		}

		return config;
	}

	function setMessage($studio, message, isError) {
		$studio.find('.iss-message')
			.text(message || '')
			.toggleClass('is-error', !!isError)
			.toggleClass('is-success', !!message && !isError);
	}

	function formatPrice($studio, amount) {
		var config = getConfig($studio);
		return config.currencySymbol + Number(amount || 0).toFixed(2);
	}

	function getCurrentShape($studio) {
		return $studio.find('input[name="sticker_shape"]').val();
	}

	function getCurrentSize($studio) {
		return $studio.find('input[name="sticker_size"]').val();
	}

	function getCurrentQuantity($studio) {
		return $studio.find('input[name="sticker_quantity"]').val();
	}

	function getPreviewShape($studio) {
		var config = getConfig($studio);
		var currentShape = getCurrentShape($studio);

		if (config.productMode === 'shape_size') {
			if (currentShape && currentShape.toLowerCase() === 'circle') {
				return 'circle';
			}

			if (currentShape && currentShape.toLowerCase() === 'square') {
				return 'square';
			}
		}

		return 'rectangle';
	}

	function parseSizeAspectRatio(sizeLabel) {
		var matches = String(sizeLabel || '').match(/(\d+(?:\.\d+)?)\s*(?:["']|in)?\s*[x×]\s*(\d+(?:\.\d+)?)/i);
		var w;
		var h;

		if (!matches) {
			return 1;
		}

		w = parseFloat(matches[1]);
		h = parseFloat(matches[2]);

		return (w > 0 && h > 0) ? (w / h) : 1;
	}

	/**
	 * Sizes the crop frame to the real aspect ratio of what's selected:
	 * always 1:1 for Circle/Square (so a "circle" is an actual circle and
	 * a "square" an actual square, regardless of the stage's responsive
	 * width/height), or the selected size's own W:H ratio for Rectangle
	 * (e.g. "5" x 3"" -> 5:3), fitted to the largest box that fits inside
	 * the stage. This is also what the server-side crop is measured
	 * against, so getting this right is what makes the saved artwork
	 * match what the customer sees on screen.
	 */
	function updateCropFrame($studio) {
		var $stage = $studio.find('.iss-preview-stage');
		var $frame = $studio.find('.iss-preview-crop-frame');
		var maskShape = getPreviewShape($studio);
		var padding = 36;
		var maxW = $stage.innerWidth() - (padding * 2);
		var maxH = $stage.innerHeight() - (padding * 2);
		var ratio = (maskShape === 'circle' || maskShape === 'square') ? 1 : parseSizeAspectRatio(getCurrentSize($studio));
		var frameW;
		var frameH;

		if (maxW <= 0 || maxH <= 0 || !ratio) {
			return;
		}

		if (maxW / maxH > ratio) {
			frameH = maxH;
			frameW = maxH * ratio;
		} else {
			frameW = maxW;
			frameH = maxW / ratio;
		}

		$frame.css({ width: frameW + 'px', height: frameH + 'px' });
	}

	function updatePreviewMask($studio) {
		var config = getConfig($studio);
		var shapeLabel = config.productMode === 'shape_size' ? (getCurrentShape($studio) || 'Rectangle') : 'Rectangle';
		var maskShape = getPreviewShape($studio);
		var $stage = $studio.find('.iss-preview-stage');

		$stage.attr('data-shape', maskShape);
		$stage.find('.iss-preview-shape-label').text(shapeLabel);
		updateCropFrame($studio);
	}

	function getSizesForSelection($studio) {
		var config = getConfig($studio);
		var shape;

		if (config.productMode === 'shape_size') {
			shape = getCurrentShape($studio);
			return config.shapes[shape] || [];
		}

		return config.sizes || [];
	}

	function toggleCustomSizeFields($studio) {
		var config = getConfig($studio);
		var isCustom = config.allowsCustomSize && getCurrentSize($studio) === config.customSizeLabel;
		var $fields = $studio.find('.iss-custom-size-fields');

		if (!$fields.length) {
			return;
		}

		$fields.prop('hidden', !isCustom);
	}

	function renderSizeOptions($studio) {
		var sizes = getSizesForSelection($studio);
		var currentSize = getCurrentSize($studio);
		var $group = $studio.find('.iss-size-group');

		$group.empty();

		if (!sizes.length) {
			$studio.find('input[name="sticker_size"]').val('');
			toggleCustomSizeFields($studio);
			return;
		}

		if (sizes.indexOf(currentSize) === -1) {
			currentSize = sizes[0];
			$studio.find('input[name="sticker_size"]').val(currentSize);
		}

		$.each(sizes, function (index, size) {
			var $button = $('<button type="button" class="iss-pill"></button>');
			$button.attr('data-value', size).text(size);

			if (size === currentSize) {
				$button.addClass('is-active');
			}

			$group.append($button);
		});

		toggleCustomSizeFields($studio);
		updatePreviewMask($studio);
	}

	function updatePrice($studio) {
		var config = getConfig($studio);
		var shape = getCurrentShape($studio);
		var size = getCurrentSize($studio);
		var quantity = getCurrentQuantity($studio);
		var group = config.productMode === 'shape_size' ? shape : 'default';
		var price = 0;

		if (
			config.pricing[group] &&
			config.pricing[group][size] &&
			typeof config.pricing[group][size][quantity] !== 'undefined'
		) {
			price = Number(config.pricing[group][size][quantity]);
		}

		$studio.find('.iss-estimate-price')
			.attr('data-price', price)
			.text(formatPrice($studio, price));
	}

	function getPreviewState($studio) {
		var state = $studio.data('previewState');

		if (!state) {
			state = {
				sourceKey: '',
				imageUrl: '',
				offsetX: 0,
				offsetY: 0,
				zoom: 1,
				appliedOffsetX: 0,
				appliedOffsetY: 0,
				appliedZoom: 1,
				dragging: false,
				startX: 0,
				startY: 0,
				baseX: 0,
				baseY: 0
			};
			$studio.data('previewState', state);
		}

		return state;
	}

	function syncPreviewFields($studio) {
		var state = getPreviewState($studio);
		var $form = $studio.find('.iss-form');

		$form.find('input[name="preview_offset_x"]').val(Math.round(state.offsetX));
		$form.find('input[name="preview_offset_y"]').val(Math.round(state.offsetY));
		$form.find('input[name="preview_zoom"]').val(Number(state.zoom).toFixed(2));
	}

	function renderPreviewTransform($studio) {
		var state = getPreviewState($studio);

		$studio.find('.iss-preview-image').css(
			'transform',
			'translate(-50%, -50%) translate(' + state.offsetX + 'px, ' + state.offsetY + 'px) scale(' + state.zoom + ')'
		);
		$studio.find('.iss-preview-zoom').val(state.zoom);
		syncPreviewFields($studio);
	}

	function getFileKey(file) {
		if (!file) {
			return '';
		}

		return [file.name || '', file.size || 0, file.lastModified || 0].join(':');
	}

	function getCropMetrics($studio) {
		var $stage = $studio.find('.iss-preview-stage');
		var $frame = $studio.find('.iss-preview-crop-frame');
		var img = $studio.find('.iss-preview-image').get(0);
		var stageWidth = $stage.innerWidth();
		var stageHeight = $stage.innerHeight();
		var framePos;
		var baseWidth;
		var baseHeight;

		if (!img || !img.naturalWidth || !img.naturalHeight || !stageWidth || !stageHeight) {
			return null;
		}

		// Re-sync the frame to the current shape/size/stage size right
		// before measuring it, so this is always accurate even if the
		// window was resized or the size selection changed since the
		// preview was last opened.
		updateCropFrame($studio);

		baseWidth = stageWidth * 0.76;
		baseHeight = baseWidth * (img.naturalHeight / img.naturalWidth);
		framePos = $frame.position();

		return {
			stageWidth: stageWidth,
			stageHeight: stageHeight,
			baseWidth: baseWidth,
			baseHeight: baseHeight,
			frameLeft: framePos.left,
			frameTop: framePos.top,
			frameWidth: $frame.outerWidth(),
			frameHeight: $frame.outerHeight()
		};
	}

	function applyCoverFit($studio, commit) {
		var state = getPreviewState($studio);
		var metrics = getCropMetrics($studio);
		var minZoom;

		if (!metrics) {
			return;
		}

		minZoom = Math.max(1, metrics.frameWidth / metrics.baseWidth, metrics.frameHeight / metrics.baseHeight);

		state.minZoom = minZoom;
		state.zoom = minZoom;
		state.offsetX = 0;
		state.offsetY = 0;

		if (commit) {
			state.appliedZoom = minZoom;
			state.appliedOffsetX = 0;
			state.appliedOffsetY = 0;
		}

		$studio.find('.iss-preview-zoom').attr({ min: minZoom.toFixed(2), max: Math.max(3, minZoom * 3).toFixed(2) });
		renderPreviewTransform($studio);
	}

	function computeCropRect($studio) {
		var state = getPreviewState($studio);
		var metrics;
		var dispWidth;
		var dispHeight;
		var imgLeft;
		var imgTop;
		var x1;
		var y1;
		var x2;
		var y2;

		if (!state.imageUrl) {
			return null;
		}

		metrics = getCropMetrics($studio);

		if (!metrics) {
			return null;
		}

		dispWidth = metrics.baseWidth * state.appliedZoom;
		dispHeight = metrics.baseHeight * state.appliedZoom;
		imgLeft = (metrics.stageWidth / 2) - (dispWidth / 2) + state.appliedOffsetX;
		imgTop = (metrics.stageHeight / 2) - (dispHeight / 2) + state.appliedOffsetY;

		x1 = (metrics.frameLeft - imgLeft) / dispWidth;
		y1 = (metrics.frameTop - imgTop) / dispHeight;
		x2 = x1 + (metrics.frameWidth / dispWidth);
		y2 = y1 + (metrics.frameHeight / dispHeight);

		x1 = Math.max(0, Math.min(1, x1));
		y1 = Math.max(0, Math.min(1, y1));
		x2 = Math.max(0, Math.min(1, x2));
		y2 = Math.max(0, Math.min(1, y2));

		if (x2 - x1 <= 0.01 || y2 - y1 <= 0.01) {
			return null;
		}

		return { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
	}

	function resetPreview($studio, keepImage, keepApplied) {
		var state = getPreviewState($studio);

		if (!keepImage) {
			state.sourceKey = '';
			state.imageUrl = '';
			$studio.find('.iss-preview-image').removeAttr('src');
			$studio.find('.iss-upload-thumbnail').removeAttr('src');
			$studio.find('.iss-upload-zone').removeClass('has-thumbnail');
		}

		state.offsetX = 0;
		state.offsetY = 0;
		state.zoom = 1;

		if (!keepApplied) {
			state.appliedOffsetX = 0;
			state.appliedOffsetY = 0;
			state.appliedZoom = 1;
		}

		state.dragging = false;
		renderPreviewTransform($studio);
	}

	function flipStudio($studio, showPreview) {
		$studio.find('.iss-card').toggleClass('is-flipped', !!showPreview);
		$studio.find('.iss-card-front').attr('aria-hidden', showPreview ? 'true' : 'false');
		$studio.find('.iss-card-back').attr('aria-hidden', showPreview ? 'false' : 'true');
	}

	function switchSelectorScreen($shell, productKey) {
		var $screen = $shell.find('[data-iss-selector-screen]');
		var $panels = $shell.find('[data-iss-product-panel]');
		var $target = productKey ? $shell.find('[data-iss-product-panel="' + productKey + '"]') : $();
		var duration = 240;

		$screen.stop(true, true);
		$panels.stop(true, true);

		if (!productKey || !$target.length) {
			$panels.each(function () {
				var $panel = $(this);
				$panel.removeClass('is-active').addClass('is-leaving');
				window.setTimeout(function () {
					$panel.prop('hidden', true).removeClass('is-leaving');
				}, duration);
			});

			$screen.prop('hidden', false).removeClass('is-hidden');
			window.requestAnimationFrame(function () {
				$screen.removeClass('is-leaving');
			});
			return;
		}

		$screen.addClass('is-leaving');
		window.setTimeout(function () {
			$screen.prop('hidden', true).addClass('is-hidden').removeClass('is-leaving');
		}, duration);

		$panels.each(function () {
			var $panel = $(this);

			if ($panel.is($target)) {
				$panel.prop('hidden', false).removeClass('is-leaving');
				window.requestAnimationFrame(function () {
					$panel.addClass('is-active');
				});
			} else {
				$panel.removeClass('is-active').prop('hidden', true).removeClass('is-leaving');
			}
		});
	}

	function loadPreviewImage($studio, file) {
		var config = getConfig($studio);
		var state = getPreviewState($studio);
		var reader;
		var fileKey = getFileKey(file);

		if (!file || !file.type || file.type.indexOf('image/') !== 0) {
			setMessage($studio, config.i18n.previewImage, true);
			return;
		}

		if (state.imageUrl && state.sourceKey === fileKey) {
			state.offsetX = state.appliedOffsetX;
			state.offsetY = state.appliedOffsetY;
			state.zoom = state.appliedZoom;
			renderPreviewTransform($studio);
			flipStudio($studio, true);
			setMessage($studio, '', false);
			return;
		}

		reader = new FileReader();
		reader.onload = function (event) {
			var $img = $studio.find('.iss-preview-image');

			state.sourceKey = fileKey;
			state.imageUrl = event.target.result;

			$img.one('load', function () {
				applyCoverFit($studio, true);
			});
			$img.attr('src', state.imageUrl);

			resetPreview($studio, true, false);
			state.sourceKey = fileKey;
			flipStudio($studio, true);
			setMessage($studio, '', false);
		};
		reader.readAsDataURL(file);
	}

	function loadUploadThumbnail($studio, file) {
		var reader;

		$studio.find('.iss-upload-zone').removeClass('has-thumbnail');
		$studio.find('.iss-upload-thumbnail').removeAttr('src');

		if (!file || !file.type || file.type.indexOf('image/') !== 0) {
			return;
		}

		reader = new FileReader();
		reader.onload = function (event) {
			$studio.find('.iss-upload-thumbnail').attr('src', event.target.result);
			$studio.find('.iss-upload-zone').addClass('has-thumbnail');
		};
		reader.readAsDataURL(file);
	}

	function resetStudio($studio) {
		var config = getConfig($studio);
		var $form = $studio.find('.iss-form');
		var firstShape = config.productMode === 'shape_size' ? Object.keys(config.shapes)[0] || '' : '';
		var firstSize = config.productMode === 'shape_size'
			? ((config.shapes[firstShape] || [])[0] || '')
			: ((config.sizes || [])[0] || '');
		var firstQty = (config.quantities || [])[0] || '';

		$form.get(0).reset();
		$studio.find('.iss-upload-file-name').text('');
		resetPreview($studio, false);
		flipStudio($studio, false);

		$studio.find('.iss-pill-group[data-target="sticker_shape"] .iss-pill').removeClass('is-active').first().addClass('is-active');
		$studio.find('.iss-pill-group[data-target="sticker_quantity"] .iss-pill').removeClass('is-active').first().addClass('is-active');

		$form.find('input[name="sticker_shape"]').val(firstShape);
		$form.find('input[name="sticker_quantity"]').val(firstQty);
		$form.find('input[name="custom_width"], input[name="custom_height"]').val('');
		$form.find('input[name="sticker_size"]').val(firstSize);

		renderSizeOptions($studio);
		updatePrice($studio);
		updatePreviewMask($studio);
	}

	function validateFileForStudio($studio, file) {
		var config = getConfig($studio);
		var extension = '';
		var parts;

		if (!file) {
			return config.i18n.uploadRequired;
		}

		parts = file.name.split('.');
		if (parts.length > 1) {
			extension = parts.pop().toLowerCase();
		}

		if (config.allowedTypes.indexOf(extension) === -1) {
			return 'Allowed files: ' + config.allowedTypes.join(', ').toUpperCase();
		}

		if (file.size > config.maxUploadMb * 1024 * 1024) {
			return 'Please choose a file under ' + config.maxUploadMb + 'MB.';
		}

		return '';
	}

	function validateCustomSize($studio) {
		var config = getConfig($studio);
		var width;
		var height;

		if (!config.allowsCustomSize || getCurrentSize($studio) !== config.customSizeLabel) {
			return '';
		}

		width = Number($studio.find('input[name="custom_width"]').val());
		height = Number($studio.find('input[name="custom_height"]').val());

		if (!width || width <= 0 || !height || height <= 0) {
			return config.i18n.customSizeHint;
		}

		return '';
	}

	$(document).on('click', '.iss-pill-group[data-target="sticker_shape"] .iss-pill', function () {
		var $button = $(this);
		var $group = $button.closest('.iss-pill-group');
		var $studio = $button.closest('.iss-studio');

		$group.find('.iss-pill').removeClass('is-active');
		$button.addClass('is-active');
		$studio.find('input[name="sticker_shape"]').val($button.data('value'));

		renderSizeOptions($studio);
		updatePrice($studio);
		updatePreviewMask($studio);
	});

	$(document).on('click', '.iss-size-group .iss-pill', function () {
		var $button = $(this);
		var $group = $button.closest('.iss-pill-group');
		var $studio = $button.closest('.iss-studio');

		$group.find('.iss-pill').removeClass('is-active');
		$button.addClass('is-active');
		$studio.find('input[name="sticker_size"]').val($button.data('value'));

		toggleCustomSizeFields($studio);
		updatePrice($studio);
		updateCropFrame($studio);
	});

	$(document).on('click', '.iss-pill-group[data-target="sticker_quantity"] .iss-pill', function () {
		var $button = $(this);
		var $group = $button.closest('.iss-pill-group');
		var $studio = $button.closest('.iss-studio');

		$group.find('.iss-pill').removeClass('is-active');
		$button.addClass('is-active');
		$studio.find('input[name="sticker_quantity"]').val($button.data('value'));

		updatePrice($studio);
	});

	$(document).on('change', '.iss-file-input', function () {
		var $input = $(this);
		var $studio = $input.closest('.iss-studio');
		var file = this.files && this.files[0] ? this.files[0] : null;
		var error = validateFileForStudio($studio, file);
		var state = getPreviewState($studio);

		if (error) {
			this.value = '';
			$studio.find('.iss-upload-file-name').text('');
			setMessage($studio, error, true);
			return;
		}

		$studio.find('.iss-upload-file-name').text(file.name);

		if (state.sourceKey !== getFileKey(file)) {
			resetPreview($studio, false);
		}

		loadUploadThumbnail($studio, file);
		setMessage($studio, '', false);
	});

	$(document).on('click', '.iss-live-preview-button', function (event) {
		var $studio = $(this).closest('.iss-studio');
		var input = $studio.find('.iss-file-input').get(0);
		var file = input && input.files ? input.files[0] : null;
		var error = validateFileForStudio($studio, file);

		event.preventDefault();
		event.stopPropagation();

		if (error) {
			setMessage($studio, error, true);
			return;
		}

		loadPreviewImage($studio, file);
	});

	$(document).on('click', '.iss-preview-back, .iss-preview-apply', function () {
		var $studio = $(this).closest('.iss-studio');
		var state = getPreviewState($studio);

		if ($(this).hasClass('iss-preview-apply')) {
			state.appliedOffsetX = state.offsetX;
			state.appliedOffsetY = state.offsetY;
			state.appliedZoom = state.zoom;
			syncPreviewFields($studio);
			setMessage($studio, 'Preview saved.', false);
		} else {
			state.offsetX = state.appliedOffsetX;
			state.offsetY = state.appliedOffsetY;
			state.zoom = state.appliedZoom;
			renderPreviewTransform($studio);
		}

		flipStudio($studio, false);
	});

	$(document).on('click', '.iss-switch-product', function () {
		var $shell = $(this).closest('[data-iss-selector]');

		if (!$shell.length) {
			return;
		}

		switchSelectorScreen($shell, '');
	});

	$(document).on('click', '[data-iss-select-product]', function () {
		var key = $(this).attr('data-iss-select-product');
		var $shell = $(this).closest('[data-iss-selector]');

		switchSelectorScreen($shell, key);
	});

	$(document).on('click', '.iss-preview-reset', function () {
		var $studio = $(this).closest('.iss-studio');

		applyCoverFit($studio, false);
	});

	$(document).on('input change', '.iss-preview-zoom', function () {
		var $studio = $(this).closest('.iss-studio');
		var state = getPreviewState($studio);
		var minZoom = state.minZoom || 1;

		state.zoom = Math.max(minZoom, Math.min(Number($(this).attr('max')) || 3, Number($(this).val()) || minZoom));
		renderPreviewTransform($studio);
	});

	$(document).on('mousedown touchstart', '.iss-preview-stage', function (event) {
		var $studio = $(this).closest('.iss-studio');
		var state = getPreviewState($studio);
		var point = event.type === 'touchstart' ? event.originalEvent.touches[0] : event;

		if (!state.imageUrl || !point) {
			return;
		}

		state.dragging = true;
		state.startX = point.clientX;
		state.startY = point.clientY;
		state.baseX = state.offsetX;
		state.baseY = state.offsetY;
		$(this).addClass('is-dragging');
		event.preventDefault();
	});

	$(document).on('mousemove touchmove', function (event) {
		$('.iss-studio').each(function () {
			var $studio = $(this);
			var state = getPreviewState($studio);
			var sourceEvent = event.originalEvent || event;
			var point = event.type === 'touchmove' ? sourceEvent.touches[0] : event;

			if (!state.dragging || !point) {
				return;
			}

			state.offsetX = state.baseX + point.clientX - state.startX;
			state.offsetY = state.baseY + point.clientY - state.startY;
			renderPreviewTransform($studio);
			event.preventDefault();
		});
	});

	$(document).on('mouseup touchend touchcancel', function () {
		$('.iss-preview-stage.is-dragging').removeClass('is-dragging');
		$('.iss-studio').each(function () {
			getPreviewState($(this)).dragging = false;
		});
	});

	$(document).on('dragover dragenter', '.iss-upload-zone', function (event) {
		event.preventDefault();
		$(this).addClass('is-dragover');
	});

	$(document).on('dragleave dragend drop', '.iss-upload-zone', function (event) {
		event.preventDefault();
		$(this).removeClass('is-dragover');
	});

	$(document).on('drop', '.iss-upload-zone', function (event) {
		var input = $(this).find('.iss-file-input').get(0);
		var files = event.originalEvent.dataTransfer.files;

		if (!input || !files || !files.length) {
			return;
		}

		input.files = files;
		$(input).trigger('change');
	});

	$(document).on('submit', '.iss-form', function (event) {
		var $form = $(this);
		var $studio = $form.closest('.iss-studio');
		var config = getConfig($studio);
		var $submit = $form.find('.iss-submit');
		var fileInput = $form.find('.iss-file-input').get(0);
		var file = fileInput && fileInput.files ? fileInput.files[0] : null;
		var fileError = validateFileForStudio($studio, file);
		var customSizeError = validateCustomSize($studio);
		var formData;
		var cropRect;

		event.preventDefault();

		if (fileError) {
			setMessage($studio, fileError, true);
			return;
		}

		if (customSizeError) {
			setMessage($studio, customSizeError, true);
			return;
		}

		cropRect = computeCropRect($studio);
		$form.find('input[name="crop_x"]').val(cropRect ? cropRect.x.toFixed(4) : 0);
		$form.find('input[name="crop_y"]').val(cropRect ? cropRect.y.toFixed(4) : 0);
		$form.find('input[name="crop_w"]').val(cropRect ? cropRect.w.toFixed(4) : 1);
		$form.find('input[name="crop_h"]').val(cropRect ? cropRect.h.toFixed(4) : 1);

		formData = new FormData(this);
		$submit.prop('disabled', true).text(config.i18n.adding);
		setMessage($studio, '', false);

		$.ajax({
			url: config.ajaxUrl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false
		}).done(function (response) {
			if (!response || !response.success) {
				setMessage($studio, response && response.data && response.data.message ? response.data.message : 'Unable to add item.', true);
				return;
			}

			setMessage($studio, response.data.message || config.i18n.addSuccess, false);
			$(document.body).trigger('wc_fragment_refresh');

			if (response.data.redirect_url) {
				window.location.href = response.data.redirect_url;
				return;
			}

			resetStudio($studio);
		}).fail(function (xhr) {
			var message = 'Unable to add item.';

			if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
				message = xhr.responseJSON.data.message;
			}

			setMessage($studio, message, true);
		}).always(function () {
			$submit.prop('disabled', false).text(config.buttonText);
		});
	});

	$(function () {
		$('.iss-studio').each(function () {
			renderSizeOptions($(this));
			updatePrice($(this));
			updatePreviewMask($(this));
		});
	});
}(jQuery));
