create table jasa (

    id_jasa serial primary key,
    id_kategori_jasa integer not null,
    id_editor integer not null,
    portofolio varchar(255) not null,
    nama_jasa varchar(100) not null,
    deskripsi_jasa text,
    harga_jasa integer not null,
    estimasi_pengerjaan varchar(30) not null,
    tanggal_upload date not null default current_date,

    foreign key (id_kategori_jasa)
        references kategori_jasa(id_kategori_jasa),

    foreign key (id_editor)
        references editor(id_editor)
);