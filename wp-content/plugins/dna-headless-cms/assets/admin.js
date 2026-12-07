jQuery(function ($) {
	// Media picker for SEO OG Image and Custom Image fields
	$(document).on('click', '.dna-media-select', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.dna-media-field');
		var frame = wp.media({
			title: 'Select Image',
			button: { text: 'Use this image' },
			multiple: false,
			library: { type: 'image' }
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			$wrap.find('.dna-media-id').val(attachment.id);
			$wrap.find('.dna-media-preview').html('<img src="' + attachment.url + '" alt="" />');
			$wrap.find('.dna-media-remove').show();
		});

		frame.open();
	});

	$(document).on('click', '.dna-media-remove', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.dna-media-field');
		$wrap.find('.dna-media-id').val('');
		$wrap.find('.dna-media-preview').empty();
		$(this).hide();
	});

	// Field Group builder: add / remove field rows
	$('#dna-add-field-row').on('click', function () {
		var $container = $('#dna-fields-container');
		var index = $container.find('.dna-field-row').length;
		var template = $('#dna-field-row-template').html().replace(/__INDEX__/g, index);
		$container.append(template);
	});

	$(document).on('click', '.dna-remove-field-row', function () {
		$(this).closest('.dna-field-row').remove();
	});

	// Auto-generate field key from label if key is empty
	$(document).on('blur', '.dna-field-label', function () {
		var $row = $(this).closest('.dna-field-row');
		var $key = $row.find('.dna-field-key');
		if (!$key.val().trim()) {
			var slug = $(this).val()
				.toLowerCase()
				.trim()
				.replace(/[^a-z0-9]+/g, '_')
				.replace(/^_+|_+$/g, '');
			$key.val(slug);
		}
	});

	// Toggle location target lists
	$('#dna_location_rule').on('change', function () {
		var val = $(this).val();
		$('.dna-target-group').hide();
		$('.dna-target-group[data-rule="' + val + '"]').show();
	});
});
