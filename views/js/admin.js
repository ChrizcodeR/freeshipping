$(document).ready(function() {
    var ajaxUrl = $('#freeshipping-ajax-container').data('ajax-url');
    var selectedProducts = [];
    var selectedCategories = [];
    var selectedCities = [];
    var editingRuleId = null;

    // Debug: Log the AJAX URL
    console.log('AJAX URL:', ajaxUrl);

    // Product search autocomplete
    $('#product-search').autocomplete({
        source: function(request, response) {
            console.log('Searching products for:', request.term);
            $.ajax({
                url: ajaxUrl,
                data: {
                    ajax: true,
                    action: 'searchProducts',
                    q: request.term
                },
                dataType: 'json',
                success: function(data) {
                    console.log('Product search results:', data);
                    response($.map(data, function(item) {
                        return {
                            label: item.text,
                            value: item.text,
                            id: item.id
                        };
                    }));
                },
                error: function(xhr, status, error) {
                    console.error('Product search error:', error);
                    response([]);
                }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            addSelectedItem('product', ui.item.id, ui.item.label);
            $(this).val('');
            return false;
        }
    });

    // Category search autocomplete
    $('#category-search').autocomplete({
        source: function(request, response) {
            console.log('Searching categories for:', request.term);
            $.ajax({
                url: ajaxUrl,
                data: {
                    ajax: true,
                    action: 'searchCategories',
                    q: request.term
                },
                dataType: 'json',
                success: function(data) {
                    console.log('Category search results:', data);
                    response($.map(data, function(item) {
                        return {
                            label: item.text,
                            value: item.text,
                            id: item.id
                        };
                    }));
                },
                error: function(xhr, status, error) {
                    console.error('Category search error:', error);
                    response([]);
                }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            addSelectedItem('category', ui.item.id, ui.item.label);
            $(this).val('');
            return false;
        }
    });

    // City search autocomplete
    $('#city-search').autocomplete({
        source: function(request, response) {
            console.log('Searching cities for:', request.term);
            $.ajax({
                url: ajaxUrl,
                data: {
                    ajax: true,
                    action: 'searchCities',
                    q: request.term
                },
                dataType: 'json',
                success: function(data) {
                    console.log('City search results:', data);
                    response($.map(data, function(item) {
                        return {
                            label: item.text,
                            value: item.text,
                            id: item.id
                        };
                    }));
                },
                error: function(xhr, status, error) {
                    console.error('City search error:', error);
                    response([]);
                }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            addSelectedItem('city', ui.item.id, ui.item.label);
            $(this).val('');
            return false;
        }
    });

    $('#manufacturer-search').autocomplete({
        source: function(request, response) {
            $.ajax({
                url: ajaxUrl,
                data: { ajax: true, action: 'searchManufacturers', q: request.term },
                dataType: 'json',
                success: function(data) {
                    response($.map(data, function(item) { return { label: item.text, value: item.text, id: item.id }; }));
                },
                error: function() { response([]); }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            addSelectedItem('manufacturer', ui.item.id, ui.item.label);
            $(this).val('');
            return false;
        }
    });

    // Add selected item function
    function addSelectedItem(type, id, label) {
        var container = '';
        var array = '';
        
        switch(type) {
            case 'product':
                container = '#selected-products';
                array = selectedProducts;
                break;
            case 'category':
                container = '#selected-categories';
                array = selectedCategories;
                break;
            case 'city':
                container = '#selected-cities';
                array = selectedCities;
                break;
            case 'manufacturer':
                container = '#selected-manufacturers';
                array = selectedManufacturers;
                break;
        }

        if (type === 'city') {
            for (var i = 0; i < array.length; i++) {
                if (String(array[i].id) === String(id) || String(array[i].name) === String(label)) {
                    return;
                }
            }
        } else {
            if (array.includes(id)) {
                return;
            }
        }

        // For cities, store the name (label) so matching works with Address->city
        if (type === 'city') {
            array.push({ id: id, name: label });
        } else if (type === 'manufacturer') {
            array.push(id);
        } else {
            array.push(id);
        }
        
        var dataId = (type === 'city') ? (id + '|' + label) : id;
        var itemHtml = '<div class="selected-item" data-type="' + type + '" data-id="' + dataId + '">' +
                        label +
                        '<span class="remove-item" data-type="' + type + '" data-id="' + dataId + '">&times;</span>' +
                        '</div>';
        
        $(container).append(itemHtml);
    }

    // Remove selected item function
    $(document).on('click', '.remove-item', function() {
        var type = $(this).data('type');
        var id = $(this).data('id');
        var array = '';

        switch(type) {
            case 'product':
                array = selectedProducts;
                break;
            case 'category':
                array = selectedCategories;
                break;
            case 'city':
                array = selectedCities;
                break;
            case 'manufacturer':
                array = selectedManufacturers;
                break;
        }

        if (type === 'city') {
            var parts = String(id).split('|');
            var cid = parts[0];
            var cname = parts[1];
            for (var i = 0; i < array.length; i++) {
                if (String(array[i].id) === String(cid) && String(array[i].name) === String(cname)) {
                    array.splice(i, 1);
                    break;
                }
            }
        } else {
            var index = array.indexOf(id);
            if (index > -1) {
                array.splice(index, 1);
            }
        }

        // Remove from DOM
        $(this).parent().remove();
    });

    // Form submission
    $('#freeshipping-rule-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = {
            ajax: true,
            action: 'saveRule',
            name: $('input[name="name"]').val(),
            description: $('textarea[name="description"]').val(),
            active: $('input[name="active"]:checked').val(),
            date_start: $('input[name="date_start"]').val(),
            date_end: $('input[name="date_end"]').val(),
            products: selectedProducts,
            categories: selectedCategories,
            cities: selectedCities.map(function(c){ return c.name; }),
            cities_ids: selectedCities.map(function(c){ return c.id; }),
            manufacturers: selectedManufacturers
        };

        if (editingRuleId) {
            formData.id_rule = editingRuleId;
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showNotification('success', response.message);
                    resetForm();
                    // Reload the page to show updated rules list
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification('error', response.message);
                }
            },
            error: function() {
                showNotification('error', 'An error occurred while saving the rule.');
            }
        });
    });

    // Edit rule functionality
    $(document).on('click', '.edit-rule', function() {
        var ruleId = $(this).data('rule-id');
        editingRuleId = ruleId;

        $.ajax({
            url: ajaxUrl,
            data: {
                ajax: true,
                action: 'getRule',
                id_rule: ruleId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    loadRuleData(response.rule);
                } else {
                    showNotification('error', response.message);
                }
            }
        });
    });

    // Load rule data for editing
    function loadRuleData(rule) {
        // Fill form fields
        $('input[name="name"]').val(rule.name);
        $('textarea[name="description"]').val(rule.description);
        $('input[name="active"][value="' + rule.active + '"]').prop('checked', true);
        function toDatetimeLocal(val){
            if(!val){return '';} var s = String(val).replace(' ','T'); return s.substring(0,16);
        }
        $('input[name="date_start"]').val(toDatetimeLocal(rule.date_start));
        $('input[name="date_end"]').val(toDatetimeLocal(rule.date_end));

        // Clear existing selections
        selectedProducts = [];
        selectedCategories = [];
        selectedCities = [];
        selectedManufacturers = [];
        $('#selected-products, #selected-categories, #selected-cities, #selected-manufacturers').empty();

        // Load products
        if (rule.products && rule.products.length > 0) {
            rule.products.forEach(function(productId) {
                // Get product name and add to selection
                $.ajax({
                    url: ajaxUrl,
                    data: {
                        ajax: true,
                        action: 'getProductInfo',
                        id_product: productId
                    },
                    dataType: 'json',
                    success: function(product) {
                        if (product) {
                            var label = product.name;
                            if (product.reference) {
                                label += ' [' + product.reference + ']';
                            }
                            label += ' (ID: ' + product.id_product + ')';
                            addSelectedItem('product', productId, label);
                        }
                    }
                });
            });
        }

        // Load categories
        if (rule.categories && rule.categories.length > 0) {
            rule.categories.forEach(function(categoryId) {
                // Get category name and add to selection
                $.ajax({
                    url: ajaxUrl,
                    data: {
                        ajax: true,
                        action: 'getCategoryInfo',
                        id_category: categoryId
                    },
                    dataType: 'json',
                    success: function(category) {
                        if (category) {
                            var label = category.name + ' (ID: ' + category.id_category + ')';
                            addSelectedItem('category', categoryId, label);
                        }
                    }
                });
            });
        }

        // Load cities (pair ids with names when available)
        if (rule.cities && rule.cities.length > 0) {
            var cityIds = rule.city_ids || [];
            for (var i = 0; i < rule.cities.length; i++) {
                var cname = rule.cities[i];
                var cid = cityIds[i] || '';
                addSelectedItem('city', cid, cname);
            }
        }

        if (rule.manufacturers && rule.manufacturers.length > 0) {
            rule.manufacturers.forEach(function(mid) {
                $.ajax({
                    url: ajaxUrl,
                    data: { ajax: true, action: 'getManufacturerInfo', id_manufacturer: mid },
                    dataType: 'json',
                    success: function(m) {
                        if (m) {
                            var label = m.name + ' (ID: ' + m.id_manufacturer + ')';
                            addSelectedItem('manufacturer', m.id_manufacturer, label);
                        }
                    }
                });
            });
        }

        // Show cancel button
        $('#cancel-edit').show();
        
        // Scroll to form
        $('html, body').animate({
            scrollTop: $('#freeshipping-rule-form').offset().top - 100
        }, 500);
    }

    // Cancel edit
    $('#cancel-edit').on('click', function() {
        resetForm();
    });

    // Delete rule functionality
    $(document).on('click', '.delete-rule', function() {
        var ruleId = $(this).data('rule-id');
        
        if (confirm('Are you sure you want to delete this rule?')) {
            $.ajax({
                url: ajaxUrl,
                data: {
                    ajax: true,
                    action: 'deleteRule',
                    id_rule: ruleId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showNotification('success', response.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showNotification('error', response.message);
                    }
                }
            });
        }
    });

    // Reset form function
    function resetForm() {
        $('#freeshipping-rule-form')[0].reset();
        selectedProducts = [];
        selectedCategories = [];
        selectedCities = [];
        $('#selected-products, #selected-categories, #selected-cities, #selected-manufacturers').empty();
        editingRuleId = null;
        $('#cancel-edit').hide();
    }

    // Show notification function
    function showNotification(type, message) {
        var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        var notification = '<div class="alert ' + alertClass + ' alert-dismissible" role="alert">' +
                          '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                          '<span aria-hidden="true">&times;</span></button>' + message + '</div>';
        
        // Remove any existing notifications
        $('.alert').remove();
        
        // Add new notification
        $('.freeshipping-form-panel .panel-body').prepend(notification);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    }
});