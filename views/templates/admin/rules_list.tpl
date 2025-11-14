<div class="panel freeshipping-rules-list">
    <div class="panel-heading">
        <i class="icon-list"></i> {l s='Free Shipping Rules' mod='freeshippingbycitycategory'}
    </div>
    
    {if !empty($rules)}
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>{l s='Rule Name' mod='freeshippingbycitycategory'}</th>
                        <th>{l s='Description' mod='freeshippingbycitycategory'}</th>
                        <th>{l s='Status' mod='freeshippingbycitycategory'}</th>
                        <th>{l s='Created' mod='freeshippingbycitycategory'}</th>
                        <th>{l s='Actions' mod='freeshippingbycitycategory'}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$rules item=rule}
                        <tr>
                            <td>{$rule.name|escape:'html':'UTF-8'}</td>
                            <td>{$rule.description|escape:'html':'UTF-8'}</td>
                            <td>
                                {if $rule.active}
                                    <span class="label label-success">{l s='Active' mod='freeshippingbycitycategory'}</span>
                                {else}
                                    <span class="label label-default">{l s='Inactive' mod='freeshippingbycitycategory'}</span>
                                {/if}
                            </td>
                            <td>{$rule.date_add|date_format:'%Y-%m-%d'}</td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-default btn-sm edit-rule" data-rule-id="{$rule.id_rule}">
                                        <i class="icon-edit"></i> {l s='Edit' mod='freeshippingbycitycategory'}
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-rule" data-rule-id="{$rule.id_rule}">
                                        <i class="icon-trash"></i> {l s='Delete' mod='freeshippingbycitycategory'}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    {else}
        <div class="alert alert-info">
            {l s='No free shipping rules have been created yet.' mod='freeshippingbycitycategory'}
        </div>
    {/if}
</div>

<style>
.freeshipping-rules-list {
    margin-bottom: 20px;
}

.freeshipping-rules-list .btn-group {
    display: flex;
    gap: 5px;
}

.freeshipping-rules-list .btn-sm {
    padding: 5px 10px;
    font-size: 12px;
}
</style>