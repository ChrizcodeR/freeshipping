<div class="panel freeshipping-form-panel">
    <div class="panel-heading">
        <i class="icon-cogs"></i> {l s='Create Free Shipping Rule' mod='freeshippingbycitycategory'}
    </div>
    
    <div class="panel-body">
        <form id="freeshipping-rule-form" method="post">
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Rule Name' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <input type="text" name="name" class="form-control" required>
                    <p class="help-block">{l s='Enter a descriptive name for this rule' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>
            
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Description' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <textarea name="description" class="form-control" rows="3"></textarea>
                    <p class="help-block">{l s='Optional description for this rule' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>
            
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Status' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <div class="radio">
                        <label>
                            <input type="radio" name="active" value="1" checked>
                            {l s='Active' mod='freeshippingbycitycategory'}
                        </label>
                    </div>
                    <div class="radio">
                        <label>
                            <input type="radio" name="active" value="0">
                            {l s='Inactive' mod='freeshippingbycitycategory'}
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Start Date' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <input type="datetime-local" name="date_start" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='End Date' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <input type="datetime-local" name="date_end" class="form-control">
                </div>
            </div>
            
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Products' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <div class="product-selector-container">
                        <input type="text" id="product-search" class="form-control" placeholder="{l s='Search products...' mod='freeshippingbycitycategory'}">
                        <div id="selected-products" class="selected-items-container"></div>
                    </div>
                    <p class="help-block">{l s='Search and select specific products for free shipping' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>
            
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Categories' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <div class="category-selector-container">
                        <input type="text" id="category-search" class="form-control" placeholder="{l s='Search categories...' mod='freeshippingbycitycategory'}">
                        <div id="selected-categories" class="selected-items-container"></div>
                    </div>
                    <p class="help-block">{l s='Search and select categories for free shipping' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>
            
            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Cities' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <div class="city-selector-container">
                        <input type="text" id="city-search" class="form-control" placeholder="{l s='Search cities...' mod='freeshippingbycitycategory'}">
                        <div id="selected-cities" class="selected-items-container"></div>
                    </div>
                    <p class="help-block">{l s='Search and select cities for free shipping' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Brands' mod='freeshippingbycitycategory'}</label>
                <div class="col-lg-9">
                    <div class="manufacturer-selector-container">
                        <input type="text" id="manufacturer-search" class="form-control" placeholder="{l s='Search brands...' mod='freeshippingbycitycategory'}">
                        <div id="selected-manufacturers" class="selected-items-container"></div>
                    </div>
                    <p class="help-block">{l s='Search and select brands for free shipping' mod='freeshippingbycitycategory'}</p>
                </div>
            </div>
            
            <div class="form-group">
                <div class="col-lg-9 col-lg-offset-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-save"></i> {l s='Save Rule' mod='freeshippingbycitycategory'}
                    </button>
                    <button type="button" class="btn btn-default" id="cancel-edit" style="display:none;">
                        {l s='Cancel' mod='freeshippingbycitycategory'}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.freeshipping-form-panel {
    margin-bottom: 20px;
}

.selected-items-container {
    margin-top: 10px;
    min-height: 40px;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 10px;
    background-color: #f9f9f9;
}

.selected-item {
    display: inline-block;
    background-color: #337ab7;
    color: white;
    padding: 5px 10px;
    margin: 2px;
    border-radius: 3px;
    font-size: 12px;
}

.selected-item .remove-item {
    margin-left: 5px;
    cursor: pointer;
    font-weight: bold;
}

.selected-item .remove-item:hover {
    color: #ffcccc;
}

.form-group {
    margin-bottom: 20px;
}

.help-block {
    margin-top: 5px;
    margin-bottom: 0;
    color: #737373;
}

.ui-autocomplete {
    max-height: 200px;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 9999 !important;
}

.ui-autocomplete .ui-menu-item {
    padding: 5px 10px;
    cursor: pointer;
}

.ui-autocomplete .ui-menu-item:hover {
    background-color: #f5f5f5;
}
</style>
