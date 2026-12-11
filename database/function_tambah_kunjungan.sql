-- membuat function untuk menambah jumlah kunjungan kategori jasa
create or replace function tambah_kunjungan(p_id_kategori_jasa int)
returns void
language plpgsql
as $$
begin
    -- menambah jumlah kunjungan berdasarkan id kategori jasa
    update statistik_kategori_jasa
    set jumlah_kunjungan = jumlah_kunjungan + 1
    where id_kategori_jasa = p_id_kategori_jasa;
end;
$$;

-- function ini dipanggil ketika customer membuka halaman jasa
-- lokasi pemanggilan: customer/jasa.php