UPDATE site_settings
SET setting_value = 'https://ranlankagold.lk'
WHERE setting_key = 'canonical_url'
  AND (setting_value = '' OR setting_value LIKE '%ranlanka.lk%');
