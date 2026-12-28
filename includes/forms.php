<?php
/** Floating-label form helpers for the auth + profile pages. */

function fl_input(array $o): string {
    $o += ['type' => 'text', 'value' => '', 'v' => '', 'required' => true, 'icon' => 'user', 'err' => '', 'auto' => 'off', 'attrs' => '', 'class' => '', 'strength' => false, 'match' => ''];
    $id = e($o['id']);
    $isPw = $o['type'] === 'password';
    $h  = '<div class="fw ' . e($o['class']) . '"><div class="fl' . ($o['err'] ? ' err' : '') . ($o['type'] === 'date' ? ' always' : '') . '">';
    $h .= '<input id="' . $id . '" name="' . e($o['name']) . '" type="' . e($o['type']) . '" value="' . ($isPw ? '' : e($o['value'])) . '" placeholder=" " autocomplete="' . e($o['auto']) . '"'
        . ($o['v'] ? ' data-v="' . e($o['v']) . '"' : '') . ($o['match'] ? ' data-match="' . e($o['match']) . '"' : '')
        . ($o['strength'] ? ' data-strength="m_' . $id . '"' : '') . ($o['required'] ? ' required' : '') . ' ' . $o['attrs'] . '>';
    $h .= '<label for="' . $id . '">' . e($o['label']) . '</label><span class="ic">' . icon($o['icon'], 18) . '</span>';
    if ($isPw) $h .= '<button type="button" class="eye" data-toggle-pass="' . $id . '" aria-label="Show password"><span class="show">' . icon('eye', 18) . '</span><span class="off">' . icon('eye-off', 18) . '</span></button>';
    $h .= '</div>' . field_err($o['err'] ? [$o['id'] => $o['err']] : [], $o['id']);
    if ($o['strength']) $h .= '<div class="meter" id="m_' . $id . '" data-level="0"><span></span><span></span><span></span><span></span></div><div class="meter-text">Use 8+ characters with upper, lower case and a number.</div>';
    return $h . '</div>';
}

function fl_textarea(array $o): string {
    $o += ['value' => '', 'v' => '', 'icon' => 'pin', 'err' => '', 'class' => ''];
    $id = e($o['id']);
    return '<div class="fw ' . e($o['class']) . '"><div class="fl' . ($o['err'] ? ' err' : '') . '"><textarea id="' . $id . '" name="' . e($o['name']) . '" placeholder=" " required'
        . ($o['v'] ? ' data-v="' . e($o['v']) . '"' : '') . ' maxlength="255">' . e($o['value']) . '</textarea><label for="' . $id . '">' . e($o['label']) . '</label><span class="ic">' . icon($o['icon'], 18) . '</span></div>'
        . field_err($o['err'] ? [$o['id'] => $o['err']] : [], $o['id']) . '</div>';
}

function auth_seg(string $role, string $name = 'role'): string {
    return '<div class="seg" role="radiogroup" aria-label="Login as">
      <input type="radio" name="' . $name . '" id="r-user" value="user"' . ($role === 'user' ? ' checked' : '') . '><label for="r-user">' . icon('user', 17) . ' User Login</label>
      <input type="radio" name="' . $name . '" id="r-admin" value="admin"' . ($role === 'admin' ? ' checked' : '') . '><label for="r-admin">' . icon('shield', 17) . ' Admin Login</label>
      <span class="thumb"></span></div>';
}

/** Plain labelled field used inside the signed-in pages (profile, change password). */
function app_input(array $o): string {
    $o += ['type' => 'text', 'value' => '', 'v' => '', 'required' => true, 'err' => '', 'attrs' => '', 'strength' => false, 'match' => '', 'auto' => 'off', 'class' => ''];
    $id = e($o['id']); $isPw = $o['type'] === 'password';
    $h = '<div class="field' . ($o['err'] ? ' err' : '') . ' ' . e($o['class']) . '"><label for="' . $id . '">' . e($o['label']) . '</label>';
    if ($isPw) $h .= '<div class="pw">';
    $h .= '<input id="' . $id . '" name="' . e($o['name']) . '" type="' . e($o['type']) . '" value="' . ($isPw ? '' : e($o['value'])) . '" autocomplete="' . e($o['auto']) . '"'
        . ($o['v'] ? ' data-v="' . e($o['v']) . '"' : '') . ($o['match'] ? ' data-match="' . e($o['match']) . '"' : '')
        . ($o['strength'] ? ' data-strength="m_' . $id . '"' : '') . ($o['required'] ? ' required' : '') . ' ' . $o['attrs'] . '>';
    if ($isPw) $h .= '<button type="button" class="eye" data-toggle-pass="' . $id . '" aria-label="Show password"><span class="show">' . icon('eye', 18) . '</span><span class="off">' . icon('eye-off', 18) . '</span></button></div>';
    $h .= field_err($o['err'] ? [$o['id'] => $o['err']] : [], $o['id']);
    if ($o['strength']) $h .= '<div class="meter" id="m_' . $id . '" data-level="0"><span></span><span></span><span></span><span></span></div><div class="meter-text">Use 8+ characters with upper, lower case and a number.</div>';
    return $h . '</div>';
}
