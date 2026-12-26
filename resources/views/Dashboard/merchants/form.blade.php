<div class="card-body">
    <div class="row">
        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => "name",
                'value' => isset($data) ? $data->name : old('name'),
                'label' => trans('admin.Name'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'email',
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => "email",
                'value' => isset($data) ? $data->email : old('email'),
                'label' => trans('admin.Email'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "phone",
                'value' => isset($data) ? $data->phone : old('phone'),
                'label' => trans('admin.Phone'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'password',
                'class' => 'form-control',
                'attribute' => isset($data) ? 'autocomplete="new-password"' : 'required autocomplete="new-password"',
                'name' => "password",
                'value' => '',
                'label' => trans('admin.Password'),
            ])
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Status') }}</label>
                <select class="form-control" name="status" style="width: 100%;">
                    @php $selectedStatus = old('status', isset($data) ? $data->status : 1); @endphp
                    <option value="1" {{ (string) $selectedStatus === '1' ? 'selected' : '' }}>{{ trans('admin.Active') }}</option>
                    <option value="0" {{ (string) $selectedStatus === '0' ? 'selected' : '' }}>{{ trans('admin.Inactive') }}</option>
                </select>
                @error('status')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>

    <h3 class="section-title">{{ trans('admin.Permissions') }}</h3>
    <div class="row">
        @php
            $merchantPermissions = [
                'can_create_products' => [trans('admin.Create products'), 1],
                'can_edit_products' => [trans('admin.Edit products'), 1],
                'can_delete_products' => [trans('admin.Delete products'), 0],
                'can_upload_images' => [trans('admin.Upload images'), 1],
                'can_import_products' => [trans('admin.Import products'), 1],
            ];
        @endphp
        @foreach ($merchantPermissions as $field => [$label, $default])
            <div class="col-lg-6">
                @php $checked = old($field, isset($data) ? (int) $data->{$field} : $default); @endphp
                @include('components.form.checkbox', [
                    'name' => $field,
                    'value' => 1,
                    'attribute' => $checked ? 'checked' : '',
                    'tag' => $field,
                    'label' => $label,
                ])
            </div>
        @endforeach
    </div>
</div>
