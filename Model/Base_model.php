<?php

/** [PBO][PEMWEB] Abstraksi CRUD dan transaksi PDO yang diwarisi model-model domain. */
abstract class Base_model
{
    protected PDO $db;

    protected string $table = '';
    protected string $primary_key = 'id';

    // [PBO] PDO dapat diinjeksi agar model terkait berbagi koneksi; jika tidak, buat koneksi sendiri.
    public function __construct(?PDO $db = null)
    {
        if ($db === null) {
            require_once __DIR__ . '/../Config/Koneksi.php';
            $db = (new database())->connect();
        }

        $this->db = $db;
    }


    //mengubah format kode dari INT ke STRING
    public function format_kode(string $prefix, int $id): string
    {
        return $prefix . '-' . str_pad($id, 4, 0, STR_PAD_LEFT); 
    }

    //mengambil semua data
    public function getAll(): array
    {
        $sql = "SELECT * FROM {$this->table}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //mengambil data berdasarkan id
    public function getById(int $id): array|false
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //menambahkan data
    // [PEMWEB] Nilai data dikirim sebagai parameter PDO untuk memisahkannya dari SQL.
    public function insert(array $data): bool
    {
        if(empty($data)) {
            return false;
        }

        $colums = array_keys($data);
        $values = array_map(fn($col) => ":$col", $colums);

        $sql = "INSERT INTO {$this->table}
                (" . implode(', ', $colums) . ")
                VALUES (" . implode(', ', $values) . ")";
                

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($data);
    }

    //update data berdasarkan id
    public function update(int $id, array $data): bool
    {
        if(empty($data)){
            return false;
        }

        $colums = [];

        foreach (array_keys($data) as $key)
            {
                $colums[] = "$key = :$key";
            }

        $sql = "UPDATE {$this->table}
                SET " . implode(', ', $colums) . "
                WHERE {$this->primary_key} = :_pk_id";

        $stmt = $this->db->prepare($sql);

        $data['_pk_id'] = $id;

        return $stmt->execute($data);
    }
    
    //menghapus data berdasarkan id
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table}
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }

    //untuk mengambil data yang baru saja dibuat
    public function lastInsertId(): string|false
    {
        return $this->db->lastInsertId();
    }
    
    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }
}
