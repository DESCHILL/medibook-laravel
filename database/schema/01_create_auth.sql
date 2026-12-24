-- Chỉ chạy trên CSDL thử mới đã được chọn khi kết nối. Không tạo hoặc chọn CSDL.
SET XACT_ABORT ON;
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
SET ANSI_PADDING ON;
SET ANSI_WARNINGS ON;
SET CONCAT_NULL_YIELDS_NULL ON;
SET ARITHABORT ON;
SET NUMERIC_ROUNDABORT OFF;

IF DB_ID() <= 4
    THROW 50001, N'Không chạy schema trên cơ sở dữ liệu hệ thống.', 1;

BEGIN TRY
    BEGIN TRANSACTION;

    IF EXISTS (SELECT 1 FROM sys.tables WHERE is_ms_shipped=0)
        THROW 50001, N'Cơ sở dữ liệu đã có bảng người dùng. Dừng để bảo vệ dữ liệu.', 1;

    CREATE TABLE dbo.TaiKhoan (
        tai_khoan_id bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_TaiKhoan PRIMARY KEY,
        email nvarchar(254) NOT NULL CONSTRAINT UQ_TaiKhoan_Email UNIQUE,
        mat_khau_hash varchar(255) NOT NULL,
        ho_ten nvarchar(150) NOT NULL,
        so_dien_thoai varchar(20) NULL,
        vai_tro varchar(20) NOT NULL,
        hoat_dong bit NOT NULL CONSTRAINT DF_TaiKhoan_HoatDong DEFAULT 1,
        tao_luc datetime2(0) NOT NULL CONSTRAINT DF_TaiKhoan_TaoLuc DEFAULT SYSDATETIME(),
        email_xac_minh_luc datetime2(0) NULL,
        CONSTRAINT CK_TaiKhoan_VaiTro CHECK (vai_tro IN ('BENH_NHAN','BAC_SI','ADMIN'))
    );

    CREATE TABLE dbo.BenhNhan (
        benh_nhan_id bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_BenhNhan PRIMARY KEY,
        tai_khoan_id bigint NOT NULL CONSTRAINT UQ_BenhNhan_TaiKhoan UNIQUE,
        ngay_sinh date NULL,
        gioi_tinh nvarchar(20) NULL,
        dia_chi nvarchar(500) NULL,
        CONSTRAINT FK_BenhNhan_TaiKhoan FOREIGN KEY (tai_khoan_id) REFERENCES dbo.TaiKhoan(tai_khoan_id)
    );

    CREATE TABLE dbo.PhienDangNhap (
        phien_id varchar(36) NOT NULL CONSTRAINT PK_PhienDangNhap PRIMARY KEY,
        tai_khoan_id bigint NOT NULL,
        tao_luc datetime2(0) NOT NULL CONSTRAINT DF_PhienDangNhap_TaoLuc DEFAULT SYSUTCDATETIME(),
        het_han_luc datetime2(0) NOT NULL,
        CONSTRAINT FK_PhienDangNhap_TaiKhoan FOREIGN KEY (tai_khoan_id) REFERENCES dbo.TaiKhoan(tai_khoan_id)
    );
    CREATE INDEX IX_PhienDangNhap_TaiKhoan ON dbo.PhienDangNhap(tai_khoan_id,het_han_luc);

    COMMIT TRANSACTION;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
