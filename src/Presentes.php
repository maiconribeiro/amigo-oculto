<?php
declare(strict_types=1);

/**
 * Acesso à tabela `presentes` (o que cada usuário quer ganhar).
 *
 * Toda alteração exige o id do dono: um usuário só edita/exclui os próprios presentes.
 */
final class Presentes
{
    public const TITULO_MAX = 150;
    public const LINK_MAX   = 2048;

    public function __construct(private PDO $pdo)
    {
    }

    /** Presentes de um usuário, do mais recente para o mais antigo. */
    public function listarDoUsuario(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, usuario_id, titulo, detalhes, link, foto, criado_em, atualizado_em
               FROM presentes
              WHERE usuario_id = ?
              ORDER BY criado_em DESC, id DESC'
        );
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Títulos de todos os presentes dos participantes de um sorteio, sem dizer de quem é cada um.
     * Ordem aleatória para não "entregar" o dono pela posição na lista.
     *
     * @return string[]
     */
    public function titulosDoSorteio(int $sorteioId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.titulo
               FROM presentes p
               JOIN sorteio_participantes sp ON sp.usuario_id = p.usuario_id
              WHERE sp.sorteio_id = ?
              ORDER BY RAND()'
        );
        $stmt->execute([$sorteioId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Um presente específico, ou null se não existir. */
    public function buscar(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, usuario_id, titulo, detalhes, link, foto, criado_em, atualizado_em
               FROM presentes WHERE id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Cadastra um presente e devolve o id criado.
     *
     * @param array{titulo:string, detalhes?:?string, link?:?string, foto?:?string} $dados
     * @throws InvalidArgumentException com a mensagem para mostrar ao usuário
     */
    public function criar(int $usuarioId, array $dados): int
    {
        $d = self::validar($dados);

        $stmt = $this->pdo->prepare(
            'INSERT INTO presentes (usuario_id, titulo, detalhes, link, foto) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $d['titulo'], $d['detalhes'], $d['link'], $d['foto']]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atualiza um presente do próprio usuário. Devolve false se o presente não for dele.
     * Para manter a foto atual, envie 'foto' com o caminho atual (ou omita a chave).
     *
     * @throws InvalidArgumentException
     */
    public function atualizar(int $id, int $usuarioId, array $dados): bool
    {
        $atual = $this->buscar($id);
        if ($atual === null || (int) $atual['usuario_id'] !== $usuarioId) {
            return false;
        }

        $dados += ['foto' => $atual['foto']];
        $d = self::validar($dados);

        $stmt = $this->pdo->prepare(
            'UPDATE presentes SET titulo = ?, detalhes = ?, link = ?, foto = ?
              WHERE id = ? AND usuario_id = ?'
        );
        $stmt->execute([$d['titulo'], $d['detalhes'], $d['link'], $d['foto'], $id, $usuarioId]);
        return true;
    }

    /**
     * Exclui um presente do próprio usuário.
     * Devolve o caminho da foto (para apagar o arquivo) ou null; false se não for dele.
     */
    public function excluir(int $id, int $usuarioId): string|false|null
    {
        $atual = $this->buscar($id);
        if ($atual === null || (int) $atual['usuario_id'] !== $usuarioId) {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM presentes WHERE id = ? AND usuario_id = ?');
        $stmt->execute([$id, $usuarioId]);
        return $atual['foto'];
    }

    /**
     * Limpa e valida os campos. Texto vazio vira NULL.
     *
     * @throws InvalidArgumentException
     */
    public static function validar(array $dados): array
    {
        $limpar = static function ($v): ?string {
            $v = trim((string) ($v ?? ''));
            return $v === '' ? null : $v;
        };

        $titulo   = $limpar($dados['titulo'] ?? null);
        $detalhes = $limpar($dados['detalhes'] ?? null);
        $link     = $limpar($dados['link'] ?? null);
        $foto     = $limpar($dados['foto'] ?? null);

        if ($titulo === null) {
            throw new InvalidArgumentException('Informe o nome do presente.');
        }
        if (mb_strlen($titulo) > self::TITULO_MAX) {
            throw new InvalidArgumentException('O nome do presente pode ter no máximo ' . self::TITULO_MAX . ' caracteres.');
        }

        if ($link !== null) {
            $esquema = strtolower((string) parse_url($link, PHP_URL_SCHEME));
            if (strlen($link) > self::LINK_MAX
                || !in_array($esquema, ['http', 'https'], true)
                || filter_var($link, FILTER_VALIDATE_URL) === false) {
                throw new InvalidArgumentException('O link precisa ser um endereço começando com http:// ou https://.');
            }
        }

        // A foto é sempre um arquivo salvo pelo próprio site, nunca um caminho vindo do usuário.
        if ($foto !== null && !preg_match('#^uploads/presentes/[A-Za-z0-9_-]+\.(jpe?g|png|webp)$#', $foto)) {
            throw new InvalidArgumentException('Foto inválida.');
        }

        return ['titulo' => $titulo, 'detalhes' => $detalhes, 'link' => $link, 'foto' => $foto];
    }
}
