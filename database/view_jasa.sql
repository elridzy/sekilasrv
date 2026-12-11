-- membuat view jasa
create or replace view view_informasi_jasa as
select
    j.id_jasa,
    j.nama_jasa,
    j.deskripsi_jasa,
    j.harga_jasa,
    j.estimasi_pengerjaan,
    j.portofolio,
    j.tanggal_upload,
    kj.id_kategori_jasa,
    kj.nama_kategori,
    e.no_wa,
    e.username_ig
from jasa j
join kategori_jasa kj
    on j.id_kategori_jasa = kj.id_kategori_jasa
join editor e
    on j.id_editor = e.id_editor;

-- view digunakan untuk menampilkan jasa kepada customer
-- lokasi pemanggilan: customer/jasa.php