<?php

namespace App\Support;

/**
 * Acervo — dados fictícios da biblioteca.
 *
 * Porte 1:1 de `library/react/src/data/mock.ts`. As sementes são as mesmas, o
 * PRNG é o mesmo `mulberry32` semeado pelo mesmo `imgHash`, e a montagem segue
 * a mesma ordem de chamadas — então obras, exemplares, leitores, empréstimos,
 * reservas e multas saem idênticos aos do React.
 *
 * Invariantes preservadas (as duas que atravessam o vertical inteiro):
 *  - **a obra não guarda disponibilidade**: quem responde "tem exemplar livre?"
 *    é a contagem de exemplares em `acervo` sem empréstimo ativo, derivada no
 *    cliente (`resources/js/app.js`, `LBQ.availableCopies`);
 *  - **a multa não guarda valor**: o registro guarda só o desfecho
 *    (aberta/paga/isenta) e o valor sai de `LBQ.fineFor`, com a memória do
 *    cálculo linha a linha.
 *
 * As datas são relativas ao instante da requisição, para prazo, atraso e
 * validade de reserva continuarem coerentes. Imagens sempre por semente
 * determinística (Unsplash), nunca picsum.photos.
 */
class LbData
{
    /** Leitor que representa o visitante da demonstração ("Minha estante"). */
    public const VISITOR_READER_ID = 1;

    /** A semente é refeita quando o dado guardado passa de 24 horas. */
    public const SEED_TTL_MS = 86400000;

    private const DAY_MS = 86400000;

    private const LOAN_COUNT = 220;

    private const HISTORY_DAYS = 120;

    // ---- Imagens ---------------------------------------------------------
    // Conjuntos Unsplash curados (IDs já verificados no monorepo).

    /** @var array<string,array<int,string>> */
    private const IMG = [
        'work' => [
            '1544947950-fa07a98d237f',
            '1543002588-bfa74002ed7e',
            '1512820790803-83ca734da794',
            '1495446815901-a7297e633e8d',
            '1541963463532-d68292c34b19',
            '1497633762265-9d179a990aa6',
            '1524995997946-a1c2e315a42f',
            '1519682337058-a94d519337bc',
            '1476275466078-4007374efbbe',
            '1516979187457-637abb4f9353',
            '1457369804613-52c61a468e7d',
            '1532012197267-da84d127e765',
        ],
        'place' => [
            '1481627834876-b7833e8f5570',
            '1521587760476-6c12a4b040da',
            '1568667256549-094345857637',
            '1507842217343-583bb7270b66',
        ],
        'people' => [
            '1500648767791-00dcc994a43e',
            '1494790108377-be9c29b29330',
            '1507003211169-0a1dd7228f2d',
            '1438761681033-6461ffad8d80',
            '1633332755192-727a05c4013d',
            '1573496359142-b8d87734a5a2',
        ],
    ];

    /** @var array<string,mixed> */
    private static array $cache = [];

    /** Instante da requisição, em ms — congelado para os dados saírem coerentes. */
    private static ?int $now = null;

    // =====================================================================
    // Regras
    // =====================================================================

    /**
     * Prazo, limite de itens e renovações por perfil; multa/dia, perfis isentos
     * e validade da reserva separada. É daqui que sai o vencimento de todo
     * empréstimo — nunca de um campo digitado no balcão.
     *
     * @return array<string,mixed>
     */
    public static function rules(): array
    {
        return [
            'term' => [
                'aluno' => ['days' => 7, 'maxItems' => 5, 'maxRenewals' => 2],
                'professor' => ['days' => 21, 'maxItems' => 10, 'maxRenewals' => 4],
                'comunidade' => ['days' => 14, 'maxItems' => 3, 'maxRenewals' => 1],
            ],
            'finePerDay' => 1.5,
            'fineExempt' => ['professor'],
            'holdValidDays' => 3,
        ];
    }

    // =====================================================================
    // Assuntos e unidades
    // =====================================================================

    /** @return array<int,array<string,mixed>> */
    public static function subjects(): array
    {
        return [
            ['id' => 1, 'slug' => 'literatura', 'name' => 'Literatura', 'icon' => 'book-open', 'color' => '#7a5af8'],
            ['id' => 2, 'slug' => 'historia', 'name' => 'História', 'icon' => 'clock', 'color' => '#f79009'],
            ['id' => 3, 'slug' => 'ciencias', 'name' => 'Ciências', 'icon' => 'activity', 'color' => '#12b76a'],
            ['id' => 4, 'slug' => 'tecnologia', 'name' => 'Tecnologia', 'icon' => 'cpu', 'color' => '#0ba5ec'],
            ['id' => 5, 'slug' => 'arte', 'name' => 'Arte e fotografia', 'icon' => 'palette', 'color' => '#f04438'],
            ['id' => 6, 'slug' => 'filosofia', 'name' => 'Filosofia', 'icon' => 'sparkles', 'color' => '#6538e8'],
            ['id' => 7, 'slug' => 'direito', 'name' => 'Direito', 'icon' => 'shield', 'color' => '#475467'],
            ['id' => 8, 'slug' => 'educacao', 'name' => 'Educação', 'icon' => 'graduation', 'color' => '#0e9384'],
            ['id' => 9, 'slug' => 'infantil', 'name' => 'Infantojuvenil', 'icon' => 'star', 'color' => '#fdb022'],
            ['id' => 10, 'slug' => 'saude', 'name' => 'Saúde', 'icon' => 'heart', 'color' => '#f63d68'],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function branches(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Unidade Central',
                'address' => 'Praça da Sé, 220 — Centro',
                'phone' => '(11) 3255-4180',
                'weekdays' => '08h — 21h',
                'saturday' => '09h — 14h',
                'coverSeed' => 'unidade-central',
            ],
            [
                'id' => 2,
                'name' => 'Unidade Vila Nova',
                'address' => 'Rua dos Bandeirantes, 47 — Vila Nova',
                'phone' => '(11) 3255-4192',
                'weekdays' => '09h — 19h',
                'saturday' => '09h — 13h',
                'coverSeed' => 'unidade-vila-nova',
            ],
            [
                'id' => 3,
                'name' => 'Unidade Campus Leste',
                'address' => 'Av. das Acácias, 1.500 — Campus Leste',
                'phone' => '(11) 3255-4133',
                'weekdays' => '07h — 22h',
                'saturday' => 'fechada',
                'coverSeed' => 'unidade-campus-leste',
            ],
        ];
    }

    // =====================================================================
    // Sementes das obras — os mesmos 60 literais de mock.ts
    // =====================================================================

    /** @var array<int,array{0:int,1:string,2:string,3:array<int,string>,4:string}> */
    private const WORK_SEEDS = [
        [1, 'A casa de barro vermelho', 'romance', ['Ivone Bragança'], '869.3'],
        [1, 'Os dias sem correnteza', 'contos reunidos', ['Aldo Peixoto Neves'], '869.3'],
        [1, 'Cartas para o inverno seguinte', 'romance epistolar', ['Marta Bezerril'], '869.3'],
        [1, 'O jardim que não pedimos', 'novela', ['Hélio Sarmento'], '869.3'],
        [1, 'Poemas de estrada aberta', 'antologia 1998–2014', ['Célia Andrade Pinto'], '869.1'],
        [1, 'A gramática do adeus', 'ensaios sobre a prosa breve', ['Renato Volpi', 'Lúcia Tavares'], '869.09'],
        [2, 'Rotas do sal e da prata', 'o comércio atlântico em três séculos', ['Anselmo Ribas'], '981'],
        [2, 'Cidades que a estrada inventou', 'interior brasileiro, 1870–1940', ['Vera Nogueira Assis'], '981.05'],
        [2, 'O século dos telegramas', 'comunicação e poder', ['Fausto Amarante'], '909.8'],
        [2, 'Memória das cheias', 'o rio e as vilas ribeirinhas', ['Dulce Marim'], '981.6'],
        [2, 'Antes do mapa', 'cartografia e imaginação', ['Otávio Sanchez Braga'], '912'],
        [2, 'Greves de fevereiro', 'trabalho e cidade no pós-guerra', ['Neusa Portela'], '981.06'],
        [3, 'A vida discreta dos fungos', 'ecologia do subsolo', ['Paula Grimaldi'], '579.5'],
        [3, 'Física para andar devagar', 'movimento, energia e intuição', ['Jonas Villaça'], '531'],
        [3, 'O clima em escala de bairro', 'microclimas urbanos', ['Elis Camarinha', 'Rui Amado'], '551.6'],
        [3, 'Química das coisas simples', 'do sabão ao pão', ['Teresa Buzzi'], '540'],
        [3, 'Estatística sem susto', 'ler números com honestidade', ['Marcos Delfino'], '519.5'],
        [3, 'Aves de quintal', 'guia de campo ilustrado', ['Bianca Ferraz Lodi'], '598'],
        [4, 'Sistemas que não caem sozinhos', 'confiabilidade na prática', ['Gabriel Sequeira'], '004.2'],
        [4, 'Bancos de dados por dentro', 'índices, transações e planos', ['Aline Kuroda'], '005.74'],
        [4, 'Redes explicadas com barbante', 'da camada física ao HTTP', ['Ivan Peçanha'], '004.6'],
        [4, 'A ética das recomendações', 'algoritmos e escolha pública', ['Sônia Reis Malta'], '006.3'],
        [4, 'Interfaces que não atrapalham', 'desenho de interação', ['Bruno Talarico'], '005.437'],
        [4, 'Criptografia para curiosos', 'segredos, chaves e confiança', ['Wagner Estrela'], '005.82'],
        [5, 'Luz de ateliê', 'retrato em película', ['Norma Chiaretti'], '770'],
        [5, 'Muros pintados', 'grafite e cidade', ['Diego Aranha Costa'], '751.7'],
        [5, 'O azul que faltava', 'pigmentos e história da pintura', ['Regina Poppe'], '750.1'],
        [5, 'Cadernos de gravura', 'xilogravura popular', ['Adelmo Vieira Rocha'], '769'],
        [5, 'Cinema de quintal', 'produção independente no interior', ['Kátia Sarmento'], '791.43'],
        [5, 'Tipografia de esquina', 'letras pintadas à mão', ['Fernão Bittencourt'], '686.22'],
        [6, 'O que devemos aos vizinhos', 'ensaio sobre obrigação', ['Clarice Bonfim'], '170'],
        [6, 'A dúvida como método', 'ceticismo e ciência', ['Rubem Guedes Filho'], '121'],
        [6, 'Tempo, hábito e liberdade', 'três lições', ['Ester Vilanova'], '128'],
        [6, 'Justiça em voz baixa', 'filosofia política do cotidiano', ['Armando Léo Prates'], '320.01'],
        [6, 'Estética do inacabado', 'sobre ruína e forma', ['Iara Mendonça'], '111.85'],
        [6, 'Lógica para conversas difíceis', 'argumentar sem vencer', ['Tobias Junqueira'], '160'],
        [7, 'Contratos em linguagem clara', 'redação e boa-fé', ['Márcia Delgado Rocha'], '346.02'],
        [7, 'O processo por dentro', 'ritos, prazos e nulidades', ['Heitor Balbino'], '347.05'],
        [7, 'Direito de vizinhança', 'conflitos urbanos', ['Silvana Coutinho'], '346.043'],
        [7, 'Trabalho e algoritmo', 'novas formas de subordinação', ['Emerson Padovan'], '344.01'],
        [7, 'Consumo e reparação', 'práticas de defesa', ['Lorena Tibúrcio'], '343.071'],
        [7, 'Ambiente e licenciamento', 'estudos de caso', ['Nuno Barcelos', 'Vânia Cerqueira'], '344.046'],
        [8, 'A aula que se escuta', 'mediação e leitura', ['Solange Peruzzo'], '371.3'],
        [8, 'Alfabetizar com o bairro', 'territórios e letramento', ['Carlos Eduardo Mainardi'], '372.4'],
        [8, 'Avaliação sem medo', 'instrumentos e devolutivas', ['Rita Salamanca'], '371.26'],
        [8, 'Bibliotecas escolares vivas', 'formação de leitores', ['Wilson Antunes Prado'], '027.8'],
        [8, 'Matemática que faz sentido', 'sequências didáticas', ['Nara Espósito'], '372.7'],
        [8, 'Educação de jovens e adultos', 'percursos e evasão', ['Jairo Bezerra Lima'], '374'],
        [9, 'O menino que colecionava trovões', 'ilustrado', ['Beatriz Cordovil'], 'I869'],
        [9, 'A biblioteca do porão', 'aventura', ['Tiago Malheiros'], 'I869'],
        [9, 'Dona Estrela e o vento sul', 'histórias para ler alto', ['Lúcia Bertoldo'], 'I869'],
        [9, 'Bicho de sete cadernos', 'poemas para crianças', ['Ana Clara Fontoura'], 'I869.1'],
        [9, 'Um dia inteiro de segunda-feira', 'novela juvenil', ['Rafael Quirino'], 'IJ869'],
        [9, 'O mapa do pátio', 'aventura ilustrada', ['Priscila Damasceno'], 'I869'],
        [10, 'Primeiros socorros no dia a dia', 'manual ilustrado', ['Ítalo Bastos'], '616.02'],
        [10, 'Sono, o remédio esquecido', 'higiene do sono', ['Camila Werneck'], '616.849'],
        [10, 'Cozinha e pressão alta', 'sal, sabor e substituições', ['Denise Frugoli'], '641.563'],
        [10, 'Saúde mental na escola', 'acolhimento e encaminhamento', ['Paulo Sérgio Tannus'], '616.89'],
        [10, 'Envelhecer em movimento', 'atividade física e autonomia', ['Marlene Iizuka'], '613.7'],
        [10, 'Vacinas: perguntas honestas', 'imunização explicada', ['Renata Chaib', 'Gil Moreno'], '614.47'],
    ];

    /** @var array<int,string> */
    private const PUBLISHERS = [
        'Editora Aurora',
        'Casa do Verbo',
        'Selo Miramar',
        'Edições Farol',
        'Tipografia Nova',
        'Editora Cerrado',
        'Livraria do Sul',
        'Boralinha Editorial',
    ];

    /** @var array<int,string> */
    private const WORK_LANGUAGES = ['pt-BR', 'pt-BR', 'pt-BR', 'pt-BR', 'en', 'es'];

    /** @var array<int,array<int,string>> */
    private const SYNOPSIS_OPEN = [
        1 => [
            'Uma narrativa de fôlego curto e memória longa, construída em capítulos que se abrem como quartos de uma casa antiga.',
            'A prosa acompanha personagens comuns em decisões que só parecem pequenas até o fim do parágrafo.',
        ],
        2 => [
            'A pesquisa parte de arquivos municipais pouco visitados e recompõe um período que os manuais resumem em duas linhas.',
            'O livro cruza documentação oficial e relatos orais para mostrar como a vida cotidiana registrou o que a política não escreveu.',
        ],
        3 => [
            'O texto apresenta os conceitos a partir de observações que qualquer leitor pode repetir em casa ou no quintal.',
            'Com linguagem direta e figuras próprias, a obra sai da fórmula para o fenômeno e volta com a fórmula explicada.',
        ],
        4 => [
            'Um guia prático que sai do jargão e mostra as decisões de projeto por trás das ferramentas que já usamos todos os dias.',
            'A obra combina fundamentos e estudos de caso reais, com exercícios que cabem em uma máquina modesta.',
        ],
        5 => [
            'Um ensaio visual com reproduções em papel couché e notas técnicas sobre materiais, gestos e ateliês.',
            'A obra percorre autores, oficinas e periferias para mostrar como a imagem se produz antes de ser assinada.',
        ],
        6 => [
            'Seis ensaios curtos que preferem a pergunta bem posta à resposta apressada.',
            'O argumento avança devagar, revisitando exemplos triviais até que eles deixem de parecer triviais.',
        ],
        7 => [
            'Manual de consulta que reúne jurisprudência recente, modelos comentados e um glossário para não especialistas.',
            'A exposição segue o rito real do procedimento, com quadros que resumem prazos e consequências de cada etapa.',
        ],
        8 => [
            'Relatos de sala de aula acompanhados de sequências didáticas prontas para adaptação em qualquer rede.',
            'A obra discute formação docente sem receita pronta, a partir de experiências documentadas em escolas públicas.',
        ],
        9 => [
            'História ilustrada para leitores em formação, com frases curtas e imagens que ampliam o texto em vez de repeti-lo.',
            'Uma aventura de leitura fluida, pensada para a leitura em voz alta e para os primeiros livros lidos sozinho.',
        ],
        10 => [
            'Guia de referência revisado por especialistas, com quadros de sinais de alerta e orientação sobre quando procurar ajuda.',
            'O livro traduz recomendações clínicas para a linguagem do dia a dia, sem prometer atalhos.',
        ],
    ];

    /** @var array<int,string> */
    private const SYNOPSIS_CLOSE = [
        'Traz bibliografia comentada e índice remissivo.',
        'Esta edição inclui posfácio inédito e notas da autoria.',
        'Acompanha caderno de imagens e sugestões de leitura.',
        'Texto revisto e ampliado para esta edição.',
        'Com prefácio da equipe de referência da biblioteca.',
    ];

    // ---- Exemplares fora de circulação -----------------------------------

    /** @var array<int,string> */
    private const MAINTENANCE_TOMBOS = ['T-00007', 'T-00031', 'T-00058', 'T-00079', 'T-00104', 'T-00127'];

    private const LOST_TOMBO = 'T-00046';

    /** @var array<int,string> */
    private const MAINTENANCE_NOTES = [
        'Encadernação solta — na oficina',
        'Páginas rasgadas, em restauro',
        'Capa danificada por umidade',
        'Aguardando reposição da folha de rosto',
        'Higienização programada',
        'Em avaliação de descarte',
    ];

    // ---- Leitores ---------------------------------------------------------

    /** @var array<int,array{0:string,1:string}> */
    private const READER_SEEDS = [
        ['Bruna Salgado', 'aluno'],
        ['Otávio Rezende', 'professor'],
        ['Marina Aguiar', 'aluno'],
        ['Sueli Campos', 'comunidade'],
        ['Denis Vilela', 'aluno'],
        ['Heloísa Furtado', 'professor'],
        ['Caio Belmonte', 'aluno'],
        ['Rita Salamanca', 'comunidade'],
        ['Wagner Estrela', 'aluno'],
        ['Nara Espósito', 'professor'],
        ['Ivo Guimarães', 'aluno'],
        ['Clarice Bonfim', 'comunidade'],
        ['Fabrício Toledo', 'aluno'],
        ['Lúcia Bertoldo', 'professor'],
        ['Tainá Moreira', 'aluno'],
        ['Everaldo Pizzi', 'comunidade'],
        ['Jussara Bandeira', 'aluno'],
        ['Rodrigo Sanches', 'aluno'],
        ['Neusa Portela', 'professor'],
        ['Léo Vasconcelos', 'aluno'],
        ['Amanda Kuroda', 'comunidade'],
        ['Sérgio Tannus', 'professor'],
        ['Bianca Lodi', 'aluno'],
        ['Elias Peçanha', 'aluno'],
        ['Verônica Almeida', 'comunidade'],
        ['Gustavo Frugoli', 'aluno'],
        ['Priscila Damasceno', 'professor'],
        ['Márcio Balbino', 'aluno'],
        ['Cristina Volpi', 'comunidade'],
        ['Anderson Quirino', 'aluno'],
        ['Simone Marim', 'aluno'],
        ['Túlio Barcelos', 'professor'],
        ['Eliane Chaib', 'comunidade'],
        ['Vitor Amarante', 'aluno'],
        ['Regina Poppe', 'professor'],
        ['Sandro Delfino', 'aluno'],
        ['Kelly Tibúrcio', 'comunidade'],
        ['Hugo Mainardi', 'aluno'],
        ['Débora Cerqueira', 'aluno'],
        ['Nelson Padovan', 'professor'],
        ['Aline Buzzi', 'comunidade'],
        ['Renan Sequeira', 'aluno'],
        ['Larissa Antunes', 'aluno'],
        ['Wilson Prado', 'comunidade'],
        ['Yara Bittencourt', 'aluno'],
    ];

    /** Leitores com pendência de cadastro — suspensos no balcão. */
    private const SUSPENDED = [16, 29, 38];

    /** @var array<int,string> */
    private const LIBRARIANS = ['Marina Aguiar', 'Otávio Rezende', 'Sueli Campos', 'Denis Vilela'];

    /** @var array<int,string> */
    private const WAIVE_REASONS = [
        'Atestado médico apresentado',
        'Falha no sistema de devolução',
        'Unidade fechada na data prevista',
    ];

    /**
     * As 18 reservas, na ordem em que entram na fila de cada obra.
     *
     * @var array<int,array{0:int,1:string,2:int,3:int|null}>
     */
    private const HOLD_PLAN = [
        [0, 'disponivel', 9, 1],
        [0, 'fila', 7, null],
        [0, 'fila', 4, null],
        [0, 'fila', 2, null],
        [1, 'disponivel', 12, 5],
        [1, 'fila', 8, null],
        [1, 'fila', 3, null],
        [2, 'expirada', 24, 12],
        [2, 'fila', 10, null],
        [2, 'fila', 6, null],
        [3, 'retirada', 30, 22],
        [3, 'fila', 5, null],
        [4, 'cancelada', 19, null],
        [4, 'fila', 11, null],
        [4, 'fila', 1, null],
        [5, 'expirada', 33, 20],
        [5, 'fila', 9, null],
        [6, 'fila', 2, null],
    ];

    // =====================================================================
    // PRNG — o mesmo mulberry32 do React
    // =====================================================================

    /** Converte para o padrão de 32 bits sem sinal (o `>>> 0` do JS). */
    private static function u32(int $n): int
    {
        return $n & 0xFFFFFFFF;
    }

    /**
     * `Math.imul` — multiplicação de 32 bits com truncamento, feita em duas
     * metades de 16 bits para o produto nunca estourar o inteiro do PHP.
     */
    private static function imul(int $a, int $b): int
    {
        $a = self::u32($a);
        $b = self::u32($b);
        $ah = ($a >> 16) & 0xFFFF;
        $al = $a & 0xFFFF;
        $bh = ($b >> 16) & 0xFFFF;
        $bl = $b & 0xFFFF;

        return self::u32($al * $bl + ((($ah * $bl + $al * $bh) & 0xFFFF) << 16));
    }

    /**
     * Gerador determinístico `mulberry32` — a mesma semente devolve sempre a
     * mesma sequência, aqui e no React.
     *
     * @return \Closure(): float
     */
    private static function mulberry32(int $seed): \Closure
    {
        $a = self::u32($seed);

        return static function () use (&$a): float {
            $a = self::u32($a + 0x6d2b79f5);
            $t = self::imul($a ^ ($a >> 15), $a | 1);
            $t = self::u32($t + self::imul($t ^ ($t >> 7), $t | 61)) ^ $t;

            return self::u32($t ^ ($t >> 14)) / 4294967296;
        };
    }

    /**
     * Mesmo hash do React (`h = (h * 31 + charCodeAt(i)) >>> 0`), lendo unidades
     * UTF-16 para bater com `String.prototype.charCodeAt`.
     */
    public static function seedHash(string $s): int
    {
        $u = mb_convert_encoding($s, 'UTF-16LE', 'UTF-8');
        $h = 0;
        $len = strlen($u);
        for ($i = 0; $i < $len; $i += 2) {
            $code = ord($u[$i]) | (ord($u[$i + 1]) << 8);
            $h = ($h * 31 + $code) % 4294967296;
        }

        return $h;
    }

    /** @return \Closure(): float */
    private static function rng(string $seed): \Closure
    {
        return self::mulberry32(self::seedHash($seed));
    }

    /**
     * @param  array<int,mixed>  $list
     * @param  \Closure(): float  $r
     */
    private static function pick(array $list, \Closure $r): mixed
    {
        return $list[(int) floor($r() * count($list))];
    }

    /** @param \Closure(): float $r */
    private static function between(\Closure $r, int $min, int $max): int
    {
        return $min + (int) floor($r() * ($max - $min + 1));
    }

    // =====================================================================
    // Imagens
    // =====================================================================

    private static function imgCategory(string $seed): string
    {
        $s = mb_strtolower($seed);
        if (preg_match('/avatar|leitor|reader|people|person|profile|user|bibliotec/u', $s)) {
            return 'people';
        }
        if (preg_match('/unidade|branch|predio|sala|salao|biblioteca|place|hero/u', $s)) {
            return 'place';
        }

        return 'work';
    }

    private static function unsplash(string $id, int $w, int $h): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}&h={$h}&fit=crop&q=70&auto=format";
    }

    /** URL determinística por semente — capas, fotos de unidade e avatares. */
    public static function image(string $seed, int $w = 640, int $h = 900): string
    {
        $ids = self::IMG[self::imgCategory($seed)];

        return self::unsplash($ids[self::seedHash('lb-'.$seed) % count($ids)], $w, $h);
    }

    /** Avatar quadrado (conjunto `people`) — leitores. */
    public static function avatar(string $seed): string
    {
        $ids = self::IMG['people'];

        return self::unsplash($ids[self::seedHash('lb-av-'.$seed) % count($ids)], 120, 120);
    }

    // =====================================================================
    // Tempo
    // =====================================================================

    /** Instante da requisição em milissegundos (o `BASE` do mock). */
    public static function nowMs(): int
    {
        return self::$now ??= (int) floor(microtime(true) * 1000);
    }

    /** ISO 8601 em UTC com milissegundos, igual ao `Date#toISOString()`. */
    private static function iso(int $ms): string
    {
        $seconds = intdiv($ms, 1000);
        $millis = $ms - $seconds * 1000;
        if ($millis < 0) {
            $seconds -= 1;
            $millis += 1000;
        }

        return gmdate('Y-m-d\TH:i:s', $seconds).'.'.str_pad((string) $millis, 3, '0', STR_PAD_LEFT).'Z';
    }

    private static function msFromIso(string $iso): int
    {
        $d = new \DateTimeImmutable($iso);

        return ((int) $d->format('U')) * 1000 + (int) $d->format('v');
    }

    private static function localFromMs(int $ms): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.intdiv($ms, 1000)))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /**
     * Data com `offset` dias a partir de hoje, numa hora de expediente.
     *
     * O deslocamento é feito com `modify('±N days')` no fuso local — subtrair
     * milissegundos de um instante já produziu data errada em outro template.
     */
    private static function dayAt(int $offsetDays, int $hour = 10, int $minute = 0): string
    {
        $d = self::localFromMs(self::nowMs())
            ->modify(($offsetDays >= 0 ? '+' : '-').abs($offsetDays).' days')
            ->setTime($hour, $minute, 0, 0);

        return self::iso(((int) $d->format('U')) * 1000);
    }

    /**
     * Vencimento a partir de um instante, pulando o domingo (a biblioteca não
     * abre) e fechando no fim do expediente.
     */
    private static function seedDueDate(int $fromMs, int $days): int
    {
        $d = self::localFromMs($fromMs + $days * self::DAY_MS);
        if ((int) $d->format('w') === 0) {
            $d = $d->modify('+1 day');
        }
        $d = $d->setTime(19, 0, 0, 0);

        return ((int) $d->format('U')) * 1000;
    }

    // =====================================================================
    // Texto
    // =====================================================================

    /** @var array<string,string> */
    private const DEACCENT = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y',
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'Ç' => 'C', 'Ñ' => 'N', 'Ý' => 'Y',
    ];

    /** Slug simples — o mesmo `slugify` do mock (NFD + remoção de acentos). */
    public static function slugify(string $value): string
    {
        $v = mb_strtolower(strtr($value, self::DEACCENT));
        $v = preg_replace('/[^a-z0-9]+/', '-', $v);

        return trim((string) $v, '-');
    }

    private static function isbnFor(int $n): string
    {
        $body = str_pad((string) (6500000000 + $n * 7919), 10, '0', STR_PAD_LEFT);

        return '978-85-'.substr($body, 0, 3).'-'.substr($body, 3, 4).'-'.substr($body, 9, 1);
    }

    // =====================================================================
    // Obras
    // =====================================================================

    /** @return array<int,array<string,mixed>> */
    public static function works(): array
    {
        if (isset(self::$cache['works'])) {
            return self::$cache['works'];
        }

        $out = [];
        foreach (self::WORK_SEEDS as $i => $seed) {
            [$subject, $title, $subtitle, $authors] = $seed;
            $r = self::rng('work-'.$title);
            $id = $i + 1;

            // Assunto principal e, em um terço das obras, um assunto secundário.
            $subjectIds = [$subject];
            if ($r() < 0.34) {
                $extra = self::between($r, 1, 10);
                if ($extra !== $subject) {
                    $subjectIds[] = $extra;
                }
            }
            $opens = self::SYNOPSIS_OPEN[$subject];

            // A ordem das chamadas ao PRNG é a mesma do literal de objeto do JS.
            $publisher = self::pick(self::PUBLISHERS, $r);
            $year = self::between($r, 2005, 2025);
            $edition = self::between($r, 1, 6).'ª edição';
            $language = self::pick(self::WORK_LANGUAGES, $r);
            $pages = self::between($r, 96, 624);
            $synopsis = $opens[(int) floor($r() * count($opens))].' '.self::pick(self::SYNOPSIS_CLOSE, $r);
            $replacementValue = self::between($r, 12, 48) * 5;
            $addedAt = self::dayAt(-self::between($r, 30, 1500), 9);

            $out[] = [
                'id' => $id,
                'slug' => self::slugify($title),
                'isbn' => self::isbnFor($id),
                'title' => $title,
                'subtitle' => $subtitle,
                'authors' => $authors,
                'publisher' => $publisher,
                'year' => $year,
                'edition' => $edition,
                'language' => $language,
                'pages' => $pages,
                'synopsis' => $synopsis,
                'subjectIds' => $subjectIds,
                'coverSeed' => 'capa-'.self::slugify($title),
                'replacementValue' => $replacementValue,
                'addedAt' => $addedAt,
            ];
        }

        return self::$cache['works'] = $out;
    }

    // =====================================================================
    // Exemplares
    // =====================================================================

    /**
     * ~140 objetos físicos. O tombo é a identidade do exemplar no balcão; a
     * situação aqui é a do objeto — a disponibilidade da obra é derivada depois.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function copiesBase(): array
    {
        if (isset(self::$cache['copiesBase'])) {
            return self::$cache['copiesBase'];
        }

        $works = self::works();
        $out = [];
        $seq = 0;

        foreach ($works as $w => $work) {
            $r = self::rng('copies-'.$work['slug']);
            $cdd = self::WORK_SEEDS[$w][4];
            $parts = explode(' ', $work['authors'][0]);
            $mark = mb_strtoupper(mb_substr((string) end($parts), 0, 3));
            // Obras infantis e didáticas circulam mais, então têm mais exemplares.
            $heavy = in_array(9, $work['subjectIds'], true) || in_array(8, $work['subjectIds'], true);
            $count = $heavy ? self::between($r, 3, 4) : self::between($r, 1, 3);

            for ($i = 0; $i < $count; $i++) {
                $seq++;
                $out[] = [
                    'id' => $seq,
                    'workId' => $work['id'],
                    'tombo' => 'T-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                    'state' => 'acervo',
                    'shelf' => $cdd.' '.$mark.($count > 1 ? '/'.($i + 1) : ''),
                    'acquiredAt' => self::dayAt(-self::between($r, 20, 2400), 9),
                ];
            }
        }

        // Alguns exemplares saem de circulação: manutenção e um extravio.
        foreach ($out as &$copy) {
            $idx = array_search($copy['tombo'], self::MAINTENANCE_TOMBOS, true);
            if ($idx !== false) {
                $copy['state'] = 'manutencao';
                $copy['note'] = self::MAINTENANCE_NOTES[$idx];
            }
            if ($copy['tombo'] === self::LOST_TOMBO) {
                $copy['state'] = 'extraviado';
                $copy['note'] = 'Não devolvido após 90 dias — baixa por extravio';
            }
        }
        unset($copy);

        return self::$cache['copiesBase'] = $out;
    }

    /**
     * Os exemplares como as telas veem: o que tem empréstimo ativo fica
     * `emprestado`, para a situação do objeto e o empréstimo contarem a mesma
     * história.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function copies(): array
    {
        if (isset(self::$cache['copies'])) {
            return self::$cache['copies'];
        }

        $loans = self::loans();
        $active = [];
        foreach ($loans as $loan) {
            if ($loan['returnedAt'] === null) {
                $active[$loan['copyId']] = true;
            }
        }

        $out = [];
        foreach (self::copiesBase() as $copy) {
            if (isset($active[$copy['id']]) && $copy['state'] === 'acervo') {
                $copy['state'] = 'emprestado';
            }
            $out[] = $copy;
        }

        return self::$cache['copies'] = $out;
    }

    // =====================================================================
    // Leitores
    // =====================================================================

    /** @param \Closure(): float $r */
    private static function registrationFor(string $profile, int $id, \Closure $r): string
    {
        if ($profile === 'aluno') {
            return self::between($r, 2021, 2026).substr((string) (100000 + $id * 137), 0, 6);
        }
        if ($profile === 'professor') {
            return 'DOC-'.str_pad((string) (300 + $id), 4, '0', STR_PAD_LEFT);
        }

        return 'COM-'.str_pad((string) (10000 + $id * 7), 5, '0', STR_PAD_LEFT);
    }

    /** @return array<int,array<string,mixed>> */
    public static function readers(): array
    {
        if (isset(self::$cache['readers'])) {
            return self::$cache['readers'];
        }

        $out = [];
        foreach (self::READER_SEEDS as $i => [$name, $profile]) {
            $id = $i + 1;
            $r = self::rng('reader-'.$name);
            $handle = str_replace('-', '.', self::slugify($name));

            $document = self::between($r, 100, 999).'.'.self::between($r, 100, 999).'.'
                .self::between($r, 100, 999).'-'.self::between($r, 10, 99);
            $registration = self::registrationFor($profile, $id, $r);
            $joinedAt = self::dayAt(-self::between($r, 40, 1800), 11);

            $out[] = [
                'id' => $id,
                'name' => $name,
                'email' => $handle.'@acervo.com',
                'avatar' => self::avatar($name),
                'document' => $document,
                'profile' => $profile,
                'registration' => $registration,
                'joinedAt' => $joinedAt,
                'active' => ! in_array($id, self::SUSPENDED, true),
            ];
        }

        return self::$cache['readers'] = $out;
    }

    // =====================================================================
    // Empréstimos
    // =====================================================================

    /**
     * ~220 empréstimos cobrindo 120 dias. A geração é cronológica e respeita a
     * ocupação de cada exemplar: um exemplar nunca sai duas vezes ao mesmo
     * tempo. Cobre atrasados em aberto, devolvidos com atraso e no prazo.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function loans(): array
    {
        if (isset(self::$cache['loans'])) {
            return self::$cache['loans'];
        }

        $r = self::mulberry32(20260905);
        $base = self::nowMs();
        $rules = self::rules();
        $readers = self::readers();
        $out = [];

        // Exemplares que circulam (o extraviado saiu e não voltou).
        $circulating = array_values(array_filter(
            self::copiesBase(),
            static fn ($c) => $c['state'] === 'acervo' || $c['state'] === 'extraviado'
        ));
        $circCount = count($circulating);
        $readerCount = count($readers);

        $busyUntil = [];
        $activeByReader = [];

        // Instantes de empréstimo distribuídos nos 120 dias, em ordem.
        $times = [];
        for ($i = 0; $i < self::LOAN_COUNT; $i++) {
            $times[] = $base - self::HISTORY_DAYS * self::DAY_MS
                + (int) floor((self::HISTORY_DAYS * self::DAY_MS * ($i + $r() * 0.9)) / self::LOAN_COUNT);
        }
        sort($times);

        $id = 0;
        foreach ($times as $t) {
            // Exemplar livre naquele instante.
            $copy = $circulating[(int) floor($r() * $circCount)];
            $guard = 0;
            while (($busyUntil[$copy['id']] ?? 0) > $t && $guard < 40) {
                $copy = $circulating[(int) floor($r() * $circCount)];
                $guard++;
            }
            if (($busyUntil[$copy['id']] ?? 0) > $t) {
                continue;
            }

            $reader = $readers[(int) floor($r() * $readerCount)];
            $term = $rules['term'][$reader['profile']];
            // Renovações prolongam o prazo — e é assim que o vencimento fica gravado.
            $renewals = $r() < 0.26 ? self::between($r, 1, $term['maxRenewals']) : 0;
            $due = self::seedDueDate($t, $term['days'] * (1 + $renewals));

            $recent = $base - $t < 42 * self::DAY_MS;
            $inHand = $activeByReader[$reader['id']] ?? 0;
            // Empréstimo antigo já voltou; entre os recentes, parte segue na mão
            // do leitor. O `&&` do JS não chama `r()` quando `recent` é falso.
            $stillOut = $recent && $r() < 0.42 && $inHand < $term['maxItems'];

            $returnedAt = null;
            if ($stillOut) {
                $until = max($due, $base) + self::DAY_MS;
                $activeByReader[$reader['id']] = $inHand + 1;
            } else {
                // 0,45–1,35 do prazo: gera devolução no prazo e com atraso.
                $factor = 0.45 + $r() * 0.9;
                $back = min(
                    $t + (int) round($term['days'] * (1 + $renewals) * $factor * self::DAY_MS),
                    $base - 3600000
                );
                $returnedAt = self::iso(max($back, $t + 3600000));
                $until = self::msFromIso($returnedAt);
            }

            $busyUntil[$copy['id']] = $until;

            $out[] = [
                'id' => ++$id,
                'copyId' => $copy['id'],
                'readerId' => $reader['id'],
                'lentAt' => self::iso($t),
                'dueAt' => self::iso($due),
                'returnedAt' => $returnedAt,
                'renewals' => $renewals,
                'lentBy' => self::LIBRARIANS[(int) floor($r() * count(self::LIBRARIANS))],
            ];
        }

        return self::$cache['loans'] = $out;
    }

    // =====================================================================
    // Reservas
    // =====================================================================

    /**
     * 18 reservas nas obras sem exemplar livre, cobrindo os cinco estados. O
     * visitante entra na fila de duas obras — é o que a "Minha estante" mostra.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function holds(): array
    {
        if (isset(self::$cache['holds'])) {
            return self::$cache['holds'];
        }

        $r = self::mulberry32(778899);
        $works = self::works();
        $copies = self::copies();
        $readers = self::readers();
        $readerCount = count($readers);
        $holdValidDays = self::rules()['holdValidDays'];

        // Obras disputadas: nenhum exemplar em `acervo` no momento da semente.
        $byWork = [];
        foreach ($copies as $copy) {
            $byWork[$copy['workId']][] = $copy;
        }
        $contested = [];
        foreach ($works as $work) {
            $list = $byWork[$work['id']] ?? [];
            if (! $list) {
                continue;
            }
            $free = false;
            foreach ($list as $copy) {
                if ($copy['state'] === 'acervo') {
                    $free = true;
                    break;
                }
            }
            if (! $free) {
                $contested[] = $work;
            }
        }
        $pool = array_slice(count($contested) >= 7 ? $contested : array_merge($contested, $works), 0, 7);
        $poolCount = count($pool);

        $out = [];
        $id = 0;
        $used = [];

        foreach (self::HOLD_PLAN as [$workIndex, $status, $ageDays, $readyDays]) {
            if ($poolCount === 0) {
                continue;
            }
            $work = $pool[$workIndex % $poolCount];

            $readerId = ($id === 1 || $id === 8)
                ? self::VISITOR_READER_ID
                : $readers[(int) floor($r() * $readerCount)]['id'];
            $guard = 0;
            while (isset($used[$work['id'].'-'.$readerId]) && $guard < 30) {
                $readerId = $readers[(int) floor($r() * $readerCount)]['id'];
                $guard++;
            }
            $used[$work['id'].'-'.$readerId] = true;

            $readyAt = $readyDays !== null ? self::dayAt(-$readyDays, 14) : null;
            $expiresAt = $readyAt !== null
                ? self::iso(self::msFromIso($readyAt) + $holdValidDays * self::DAY_MS)
                : null;

            $out[] = [
                'id' => ++$id,
                'workId' => $work['id'],
                'readerId' => $readerId,
                'createdAt' => self::dayAt(-$ageDays, 10, self::between($r, 0, 59)),
                'status' => $status,
                'readyAt' => $readyAt,
                'expiresAt' => $expiresAt,
            ];
        }

        return self::$cache['holds'] = $out;
    }

    // =====================================================================
    // Multas — só o desfecho
    // =====================================================================

    /**
     * A multa nunca nasce com valor: o registro guarda apenas aberta/paga/
     * isenta, e o valor é refeito na data consultada por `LBQ.fineFor`.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function fines(): array
    {
        if (isset(self::$cache['fines'])) {
            return self::$cache['fines'];
        }

        $r = self::mulberry32(424242);
        $base = self::nowMs();
        $rules = self::rules();
        $readersById = [];
        foreach (self::readers() as $reader) {
            $readersById[$reader['id']] = $reader;
        }

        $out = [];
        $id = 0;

        foreach (self::loans() as $loan) {
            $reader = $readersById[$loan['readerId']];
            $due = self::msFromIso($loan['dueAt']);
            $end = $loan['returnedAt'] !== null ? self::msFromIso($loan['returnedAt']) : $base;
            if ($end <= $due) {
                continue;
            }

            if (in_array($reader['profile'], $rules['fineExempt'], true)) {
                $out[] = [
                    'id' => ++$id,
                    'loanId' => $loan['id'],
                    'status' => 'isenta',
                    'settledAt' => $loan['returnedAt'],
                    'waivedReason' => 'Perfil isento de multa pelo regulamento',
                ];

                continue;
            }

            if ($loan['returnedAt'] === null) {
                // Atraso em aberto: a multa cresce enquanto o exemplar não volta.
                $out[] = ['id' => ++$id, 'loanId' => $loan['id'], 'status' => 'aberta', 'settledAt' => null];

                continue;
            }

            // Devolvido com atraso: quase sempre pago no balcão; parte fica em
            // aberto e algumas poucas viram isenção justificada.
            $roll = $r();
            if ($roll < 0.72) {
                $out[] = ['id' => ++$id, 'loanId' => $loan['id'], 'status' => 'paga', 'settledAt' => $loan['returnedAt']];
            } elseif ($roll < 0.9) {
                $out[] = ['id' => ++$id, 'loanId' => $loan['id'], 'status' => 'aberta', 'settledAt' => null];
            } else {
                $out[] = [
                    'id' => ++$id,
                    'loanId' => $loan['id'],
                    'status' => 'isenta',
                    'settledAt' => $loan['returnedAt'],
                    'waivedReason' => self::pick(self::WAIVE_REASONS, $r),
                ];
            }
        }

        return self::$cache['fines'] = $out;
    }

    // =====================================================================
    // Buscas usadas pelos controllers (título da página)
    // =====================================================================

    /** @return array<string,mixed>|null */
    public static function workBySlug(string $slug): ?array
    {
        foreach (self::works() as $work) {
            if ($work['slug'] === $slug) {
                return $work;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    public static function workById(int $id): ?array
    {
        foreach (self::works() as $work) {
            if ($work['id'] === $id) {
                return $work;
            }
        }

        return null;
    }
}
