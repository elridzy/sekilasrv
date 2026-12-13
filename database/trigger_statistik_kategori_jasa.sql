-- membuat function untuk menambahkan statistik kategori baru
create or replace function buat_statistik_kategori()
returns trigger
language plpgsql
as $$
begin
    -- membuat data statistik untuk kategori yang baru ditambahkan
    insert into statistik_kategori_jasa (id_kategori_jasa)
    values (new.id_kategori_jasa);
    return new;
end;
$$;

-- membuat trigger setelah kategori jasa ditambahkan
create trigger trigger_buat_statistik_kategori
after insert on kategori_jasa
for each row
execute function buat_statistik_kategori();

-- trigger berjalan otomatis ketika kategori jasa baru ditambahkan
-- lokasi pemanggilan: editor/kategori_jasa/proses_tambah.php