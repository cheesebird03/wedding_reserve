<?php
function upload_image($file, $dest_dir_abs, $dest_dir_web){
  if(!isset($file) || !isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return [null, '파일 업로드 오류'];
  if(!is_uploaded_file($file['tmp_name'])) return [null, '업로드 파일이 아닙니다'];

  $max = 8 * 1024 * 1024;
  if(($file['size'] ?? 0) > $max) return [null, '파일이 너무 큽니다(최대 8MB)'];

  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mime = finfo_file($finfo, $file['tmp_name']);
  finfo_close($finfo);

  $allow = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
  ];
  if(!isset($allow[$mime])) return [null, '허용되지 않은 이미지 형식입니다(jpg/png/webp/gif)'];

  if(!is_dir($dest_dir_abs)){
    if(!mkdir($dest_dir_abs, 0755, true)) return [null, '업로드 폴더 생성 실패'];
  }

  $ext = $allow[$mime];
  $name = date('YmdHis').'_'.bin2hex(random_bytes(6)).'.'.$ext;
  $abs = rtrim($dest_dir_abs,'/').'/'.$name;

  if(!move_uploaded_file($file['tmp_name'], $abs)) return [null, '파일 저장 실패'];

  $web = rtrim($dest_dir_web,'/').'/'.$name;
  return [$web, null];
}
