import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import ApexCharts from 'apexcharts';
import i18n, {
  LANGUAGES,
  formatCurrency,
  formatCurrencyCompact,
  formatCompact,
  formatDate,
  formatDateTime,
  formatDayMonth,
  formatTime,
  formatNumber,
  formatPercent,
} from './i18n.js';
import './pwa.js';

window.Alpine = Alpine;

// ─── Magics do Alpine expostos como globais ─────────────────────────────────
// As fábricas de página (catalogPage(), circulationPage(), …) são funções
// declaradas num <script>, fora do escopo de expressão do Alpine — que é onde o
// with(scope) coloca os magics. O Alpine injeta os magics no OBJETO DE DADOS
// (injectMagics), não no window, então um `$store` ou `$t` nu dentro dessas
// funções seria ReferenceError. Espelhamos os magics em window para que elas
// continuem legíveis. Alpine.store() devolve o mesmo proxy reativo do magic,
// então os getters que leem daqui continuam reativos.
window.$store = new Proxy(
  {},
  { get: (_target, name) => (typeof name === 'string' ? Alpine.store(name) : undefined) }
);
const registerMagic = Alpine.magic.bind(Alpine);
Alpine.magic = (name, callback) => {
  registerMagic(name, callback);
  // ATENÇÃO: tem de ser `$${name}` — com um `$` só o build passa e define
  // window.t/window.q em vez de window.$t/window.$q, e a página só quebra em
  // runtime.
  Object.defineProperty(window, `$${name}`, { configurable: true, get: () => callback() });
};

Alpine.plugin(collapse);
window.ApexCharts = ApexCharts;

// ─── localStorage helpers (espelham o persist do zustand) ───────────────────
function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    // o persist do zustand embrulha o estado em { state, version }
    return parsed && parsed.state ? parsed.state : parsed;
  } catch (_) {
    return fallback;
  }
}
function save(key, state, version = 0) {
  try {
    localStorage.setItem(key, JSON.stringify({ state, version }));
  } catch (_) {}
}

const LB = window.LB || {};
const clone = (value) => JSON.parse(JSON.stringify(value ?? null));
const nextId = (rows) => (rows.length ? Math.max(...rows.map((r) => r.id)) + 1 : 1);

// ===========================================================================
// Imagens — porte de library/react src/data/mock.ts
// Nunca use picsum.photos: a URL é determinística por semente.
// ===========================================================================
const IMG = {
  work: [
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
  place: [
    '1481627834876-b7833e8f5570',
    '1521587760476-6c12a4b040da',
    '1568667256549-094345857637',
    '1507842217343-583bb7270b66',
  ],
  people: [
    '1500648767791-00dcc994a43e',
    '1494790108377-be9c29b29330',
    '1507003211169-0a1dd7228f2d',
    '1438761681033-6461ffad8d80',
    '1633332755192-727a05c4013d',
    '1573496359142-b8d87734a5a2',
  ],
};

function imgHash(s) {
  let h = 0;
  for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
  return h;
}

function imgCategory(seed) {
  const s = String(seed).toLowerCase();
  if (/avatar|leitor|reader|people|person|profile|user|bibliotec/.test(s)) return 'people';
  if (/unidade|branch|predio|sala|salao|biblioteca|place|hero/.test(s)) return 'place';
  return 'work';
}

function unsplash(id, w, h) {
  return `https://images.unsplash.com/photo-${id}?w=${w}&h=${h}&fit=crop&q=70&auto=format`;
}

/** URL determinística por semente — capas, fotos de unidade e avatares. */
export function lbImage(seed, w = 640, h = 900) {
  const ids = IMG[imgCategory(seed)];
  return unsplash(ids[imgHash('lb-' + String(seed)) % ids.length], w, h);
}
window.lbImage = lbImage;

/** Slug simples, usado ao cadastrar obra na área do bibliotecário. */
function slugify(value) {
  return String(value)
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
}

/** Leitor que representa o visitante da demonstração. */
const VISITOR_READER_ID = LB.visitorReaderId ?? 1;
window.VISITOR_READER_ID = VISITOR_READER_ID;

// ===========================================================================
// Consultas derivadas — porte 1:1 de library/react src/data/query.ts
//
// Duas convenções valem para o arquivo inteiro:
//
// 1. **O "agora" entra por parâmetro.** Nenhuma derivação lê o relógio duas
//    vezes: quem precisa da hora resolve uma vez (o store `clock`) e passa
//    adiante. Duas leituras dentro do mesmo cálculo já produziram tela
//    inconsistente em template anterior.
// 2. **Nada de campo gravado onde cabe derivação.** Disponibilidade sai da
//    contagem de exemplares; multa sai da conta com memória; situação do
//    empréstimo sai da comparação de datas.
// ===========================================================================
const DAY_MS = 86400000;

const money = (v) => Math.round(v * 100) / 100;

const LBQ = {
  DAY_MS,

  // ---- Buscas simples ----------------------------------------------------
  workById: (list, id) => list.find((w) => w.id === id),
  workBySlug: (list, slug) => list.find((w) => w.slug === slug),
  copyById: (list, id) => list.find((c) => c.id === id),
  copyByTombo: (list, tombo) =>
    list.find((c) => c.tombo.toLowerCase() === String(tombo).trim().toLowerCase()),
  readerById: (list, id) => list.find((r) => r.id === id),
  subjectById: (list, id) => list.find((s) => s.id === id),
  subjectBySlug: (list, slug) => list.find((s) => s.slug === slug),
  loanById: (list, id) => list.find((l) => l.id === id),
  holdById: (list, id) => list.find((h) => h.id === id),
  fineOfLoan: (list, loanId) => list.find((f) => f.loanId === loanId),

  /** Dia (meia-noite local) de um instante, para agrupar por data. */
  startOfDay(ms) {
    const d = new Date(ms);
    d.setHours(0, 0, 0, 0);
    return d.getTime();
  },

  /** Diferença em dias corridos entre dois instantes, arredondada para baixo. */
  daysBetween(fromMs, toMs) {
    return Math.floor((LBQ.startOfDay(toMs) - LBQ.startOfDay(fromMs)) / DAY_MS);
  },

  // =======================================================================
  // 1. Prazo por perfil
  // =======================================================================

  /**
   * Vencimento a partir do perfil do leitor: `from + rules.term[perfil].days`,
   * pulando o domingo — a biblioteca não abre e devolver na segunda não pode
   * gerar multa. `skippedSunday` existe para a tela dizer que a regra foi
   * aplicada, em vez de só mostrar a data.
   */
  dueDateFor(profile, from, rules) {
    const term = rules.term[profile];
    const fromMs = typeof from === 'number' ? from : new Date(from).getTime();

    const due = new Date(fromMs + term.days * DAY_MS);
    const skippedSunday = due.getDay() === 0;
    if (skippedSunday) due.setDate(due.getDate() + 1);
    // Devolução até o fim do expediente do dia do vencimento.
    due.setHours(19, 0, 0, 0);

    return {
      profile,
      days: term.days,
      maxItems: term.maxItems,
      maxRenewals: term.maxRenewals,
      dueAt: due.toISOString(),
      skippedSunday,
    };
  },

  // =======================================================================
  // 2. Obra × exemplar — a disponibilidade é derivada
  // =======================================================================

  activeLoans: (loans) => loans.filter((l) => l.returnedAt === null),
  activeLoanOfCopy: (loans, copyId) => loans.find((l) => l.copyId === copyId && l.returnedAt === null),
  copiesOfWork: (copies, workId) => copies.filter((c) => c.workId === workId),

  /**
   * Exemplares livres da obra: os que estão em `acervo` **menos** os que têm
   * empréstimo ativo. É esta contagem que responde "tem para levar?" — a obra
   * nunca guarda um campo `disponivel`.
   */
  availableCopies(copies, loans, workId) {
    const busy = new Set(LBQ.activeLoans(loans).map((l) => l.copyId));
    return LBQ.copiesOfWork(copies, workId).filter((c) => c.state === 'acervo' && !busy.has(c.id));
  },

  availabilityOf(copies, loans, workId) {
    const list = LBQ.copiesOfWork(copies, workId);
    const busy = new Set(LBQ.activeLoans(loans).map((l) => l.copyId));
    return {
      total: list.length,
      available: list.filter((c) => c.state === 'acervo' && !busy.has(c.id)).length,
      onLoan: list.filter((c) => c.state === 'emprestado' || busy.has(c.id)).length,
      maintenance: list.filter((c) => c.state === 'manutencao').length,
      lost: list.filter((c) => c.state === 'extraviado').length,
    };
  },

  isAvailable(copies, loans, workId) {
    return LBQ.availableCopies(copies, loans, workId).length > 0;
  },

  /** Situação real do exemplar: o objeto e o empréstimo ativo, juntos. */
  copyStateOf(copy, loans) {
    if (copy.state === 'manutencao' || copy.state === 'extraviado') return copy.state;
    return LBQ.activeLoanOfCopy(loans, copy.id) ? 'emprestado' : 'acervo';
  },

  // =======================================================================
  // 3. Empréstimo — situação e atraso derivados
  // =======================================================================

  /** Situação do empréstimo na data consultada. Nunca gravada. */
  loanStatus(loan, now) {
    if (loan.returnedAt !== null) return 'devolvido';
    return new Date(loan.dueAt).getTime() < now ? 'atrasado' : 'ativo';
  },

  /** Dias de atraso: até a devolução, se houve; até `now`, se ainda está fora. */
  lateDaysOf(loan, now) {
    const due = new Date(loan.dueAt).getTime();
    const end = loan.returnedAt ? new Date(loan.returnedAt).getTime() : now;
    const diff = LBQ.daysBetween(due, end);
    return diff > 0 ? diff : 0;
  },

  /** Dias que faltam para vencer (negativo quando já venceu). */
  daysLeft(loan, now) {
    return LBQ.daysBetween(now, new Date(loan.dueAt).getTime());
  },

  loansOfReader(loans, readerId) {
    return loans
      .filter((l) => l.readerId === readerId)
      .sort((a, b) => String(b.lentAt).localeCompare(String(a.lentAt)));
  },

  activeLoansOfReader(loans, readerId) {
    return LBQ.loansOfReader(loans, readerId).filter((l) => l.returnedAt === null);
  },

  loansOfWork(loans, copies, workId) {
    const ids = new Set(LBQ.copiesOfWork(copies, workId).map((c) => c.id));
    return loans
      .filter((l) => ids.has(l.copyId))
      .sort((a, b) => String(b.lentAt).localeCompare(String(a.lentAt)));
  },

  overdueLoans(loans, now) {
    return LBQ.activeLoans(loans)
      .filter((l) => new Date(l.dueAt).getTime() < now)
      .sort((a, b) => String(a.dueAt).localeCompare(String(b.dueAt)));
  },

  /** Empréstimos que vencem dentro dos próximos `days` dias. */
  dueSoon(loans, days, now) {
    const limit = now + days * DAY_MS;
    return LBQ.activeLoans(loans)
      .filter((l) => {
        const due = new Date(l.dueAt).getTime();
        return due >= now && due <= limit;
      })
      .sort((a, b) => String(a.dueAt).localeCompare(String(b.dueAt)));
  },

  // =======================================================================
  // 4. Renovação — recusada por fila, limite ou atraso
  // =======================================================================

  /**
   * A recusa mais característica da biblioteca é a **fila**: se a obra tem
   * reserva ativa, o exemplar precisa voltar para a próxima pessoa, e a
   * resposta diz quantas estão esperando. Depois vêm limite e atraso.
   */
  canRenew(loans, holds, copies, readers, rules, loanId, now) {
    const loan = LBQ.loanById(loans, loanId);
    if (!loan) return { ok: false, reason: 'devolvido' };
    if (loan.returnedAt !== null) return { ok: false, reason: 'devolvido' };

    const copy = LBQ.copyById(copies, loan.copyId);
    const reader = LBQ.readerById(readers, loan.readerId);
    if (!copy || !reader) return { ok: false, reason: 'devolvido' };

    const term = rules.term[reader.profile];

    // 1) Fila de reserva na obra — a regra que separa biblioteca de admin genérico.
    const waiting = holds.filter(
      (h) => h.workId === copy.workId && (h.status === 'fila' || h.status === 'disponivel')
    ).length;
    if (waiting > 0) return { ok: false, reason: 'fila', waiting };

    // 2) Limite de renovações do perfil.
    if (loan.renewals >= term.maxRenewals) {
      return { ok: false, reason: 'limite', used: loan.renewals, max: term.maxRenewals };
    }

    // 3) Empréstimo em atraso: primeiro devolve (e acerta a multa).
    const late = LBQ.lateDaysOf(loan, now);
    if (late > 0) return { ok: false, reason: 'atrasado', lateDays: late };

    // A renovação conta a partir do vencimento atual, não de hoje.
    const applied = LBQ.dueDateFor(reader.profile, new Date(loan.dueAt).getTime(), rules);
    return { ok: true, used: loan.renewals, max: term.maxRenewals, nextDueAt: applied.dueAt };
  },

  // =======================================================================
  // 5. Multa — derivada, com memória linha a linha
  // =======================================================================

  /**
   * `min(dias de atraso × multa/dia, valor de reposição)`, zero para perfil
   * isento. O valor **nunca** é gravado: o registro guarda só o desfecho e a
   * conta é refeita na data consultada, devolvendo os passos para a tela
   * mostrar a memória do cálculo.
   */
  fineFor(loans, copies, works, readers, rules, loanId, at) {
    const empty = {
      loanId,
      lateDays: 0,
      perDay: rules.finePerDay,
      subtotal: 0,
      cap: 0,
      capApplied: false,
      exempt: false,
      amount: 0,
      steps: [],
    };

    const loan = LBQ.loanById(loans, loanId);
    if (!loan) return empty;

    const copy = LBQ.copyById(copies, loan.copyId);
    const work = copy ? LBQ.workById(works, copy.workId) : undefined;
    const reader = LBQ.readerById(readers, loan.readerId);
    if (!copy || !work || !reader) return empty;

    const lateDays = LBQ.lateDaysOf(loan, at);
    const cap = work.replacementValue;
    const perDay = rules.finePerDay;
    const exempt = rules.fineExempt.includes(reader.profile);
    const subtotal = money(lateDays * perDay);
    const capApplied = !exempt && lateDays > 0 && subtotal > cap;
    const amount = exempt ? 0 : Math.min(subtotal, cap);

    if (lateDays === 0) return { ...empty, cap, perDay };

    const steps = [];
    steps.push({ key: 'days', value: String(lateDays) });
    steps.push({ key: 'perDay', value: String(perDay) });
    steps.push({ key: 'subtotal', value: String(subtotal) });
    steps.push({ key: 'cap', value: String(cap) });
    if (capApplied) steps.push({ key: 'capApplied', value: String(cap) });
    if (exempt) steps.push({ key: 'exempt', value: reader.profile });

    return { loanId, lateDays, perDay, subtotal, cap, capApplied, exempt, amount: money(amount), steps };
  },

  /** Débito em aberto do leitor: soma das multas `aberta` dos seus empréstimos. */
  readerDebt(loans, copies, works, readers, fines, rules, readerId, at) {
    const mine = new Set(LBQ.loansOfReader(loans, readerId).map((l) => l.id));
    let total = 0;
    for (const fine of fines) {
      if (fine.status !== 'aberta' || !mine.has(fine.loanId)) continue;
      total += LBQ.fineFor(loans, copies, works, readers, rules, fine.loanId, at).amount;
    }
    return money(total);
  },

  /** Multas com tudo o que a tela precisa — inclusive o valor recalculado. */
  fineRows(fines, loans, copies, works, readers, rules, at) {
    const out = [];
    for (const fine of fines) {
      const loan = LBQ.loanById(loans, fine.loanId);
      if (!loan) continue;
      const copy = LBQ.copyById(copies, loan.copyId);
      const work = copy ? LBQ.workById(works, copy.workId) : undefined;
      const reader = LBQ.readerById(readers, loan.readerId);
      if (!copy || !work || !reader) continue;
      out.push({
        fine,
        loan,
        reader,
        work,
        copy,
        breakdown: LBQ.fineFor(loans, copies, works, readers, rules, fine.loanId, at),
      });
    }
    return out.sort((a, b) => String(b.loan.dueAt).localeCompare(String(a.loan.dueAt)));
  },

  /** Total em aberto na biblioteca, recalculado na data consultada. */
  openFineTotal(fines, loans, copies, works, readers, rules, at) {
    let total = 0;
    for (const fine of fines) {
      if (fine.status !== 'aberta') continue;
      total += LBQ.fineFor(loans, copies, works, readers, rules, fine.loanId, at).amount;
    }
    return money(total);
  },

  // =======================================================================
  // 6. Fila de reservas com validade
  // =======================================================================

  /** Reservas em `fila` da obra, na ordem de chegada, com a posição de cada uma. */
  holdQueue(holds, workId) {
    return holds
      .filter((h) => h.workId === workId && h.status === 'fila')
      .sort((a, b) => String(a.createdAt).localeCompare(String(b.createdAt)))
      .map((hold, i) => ({ hold, position: i + 1 }));
  },

  /** Reserva já separada no balcão, esperando o leitor buscar. */
  readyHold(holds, workId) {
    return holds.find((h) => h.workId === workId && h.status === 'disponivel');
  },

  /** Quantas pessoas a obra tem esperando (fila + separada no balcão). */
  waitingCount(holds, workId) {
    return holds.filter((h) => h.workId === workId && (h.status === 'fila' || h.status === 'disponivel'))
      .length;
  },

  holdsOfReader(holds, readerId) {
    return holds
      .filter((h) => h.readerId === readerId)
      .sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)));
  },

  /** Posição do leitor na fila da obra (0 quando não está na fila). */
  positionOf(holds, workId, readerId) {
    const entry = LBQ.holdQueue(holds, workId).find((e) => e.hold.readerId === readerId);
    return entry ? entry.position : 0;
  },

  holdExpired(hold, at) {
    return hold.status === 'disponivel' && hold.expiresAt !== null && new Date(hold.expiresAt).getTime() < at;
  },

  /**
   * Move a fila da obra na data recebida.
   *
   * Primeiro as reservas `disponivel` vencidas viram `expirada` — quem não
   * buscou cede a vez. Depois, se ninguém está com a reserva separada, a
   * primeira da fila vira `disponivel` e vale `rules.holdValidDays` dias.
   *
   * Função pura sobre `at`: o resultado não depende do relógio de quem chamou,
   * então a mesma devolução reproduz sempre a mesma fila.
   */
  promoteHold(holds, workId, at, rules) {
    const expired = [];

    let next = holds.map((h) => {
      if (h.workId !== workId) return h;
      if (LBQ.holdExpired(h, at)) {
        const updated = { ...h, status: 'expirada' };
        expired.push(updated);
        return updated;
      }
      return h;
    });

    // Ainda há alguém com a reserva separada no balcão: a fila não anda.
    const stillReady = next.some((h) => h.workId === workId && h.status === 'disponivel');
    if (stillReady) return { holds: next, promoted: null, expired };

    const first = next
      .filter((h) => h.workId === workId && h.status === 'fila')
      .sort((a, b) => String(a.createdAt).localeCompare(String(b.createdAt)))[0];
    if (!first) return { holds: next, promoted: null, expired };

    const promoted = {
      ...first,
      status: 'disponivel',
      readyAt: new Date(at).toISOString(),
      expiresAt: new Date(at + rules.holdValidDays * DAY_MS).toISOString(),
    };
    next = next.map((h) => (h.id === promoted.id ? promoted : h));

    return { holds: next, promoted, expired };
  },

  /** Passa a fila de todas as obras — usado ao abrir a área do bibliotecário. */
  refreshAllHolds(holds, at, rules) {
    const workIds = Array.from(new Set(holds.map((h) => h.workId)));
    let list = holds;
    const expired = [];
    let promoted = null;

    for (const workId of workIds) {
      const step = LBQ.promoteHold(list, workId, at, rules);
      list = step.holds;
      expired.push(...step.expired);
      if (step.promoted && !promoted) promoted = step.promoted;
    }

    return { holds: list, promoted, expired };
  },

  /** Dias que faltam para a reserva separada perder a validade. */
  holdDaysLeft(hold, at) {
    if (!hold.expiresAt) return 0;
    return LBQ.daysBetween(at, new Date(hold.expiresAt).getTime());
  },

  // =======================================================================
  // Busca no acervo
  // =======================================================================

  normalize(value) {
    return String(value)
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .toLowerCase();
  },

  /** Busca por título, subtítulo, autoria e ISBN. */
  searchWorks(works, term) {
    const q = LBQ.normalize(String(term || '').trim());
    if (!q) return works;
    return works.filter((w) => {
      const haystack = LBQ.normalize(
        `${w.title} ${w.subtitle} ${w.authors.join(' ')} ${w.isbn} ${w.publisher}`
      );
      return haystack.includes(q) || w.isbn.replace(/-/g, '').includes(q.replace(/-/g, ''));
    });
  },

  filterWorks(works, copies, loans, filters) {
    let list = LBQ.searchWorks(works, filters.term);

    if (filters.subjectId) list = list.filter((w) => w.subjectIds.includes(filters.subjectId));
    if (filters.language) list = list.filter((w) => w.language === filters.language);
    if (filters.year) {
      const [min, max] = String(filters.year).split('-').map(Number);
      list = list.filter((w) => w.year >= min && w.year <= (max || min));
    }
    if (filters.onlyAvailable) list = list.filter((w) => LBQ.isAvailable(copies, loans, w.id));

    return LBQ.sortWorks(list, loans, copies, filters.sort);
  },

  sortWorks(works, loans, copies, sort) {
    const list = [...works];
    switch (sort) {
      case 'title':
        return list.sort((a, b) => a.title.localeCompare(b.title, 'pt-BR'));
      case 'author':
        return list.sort((a, b) => a.authors[0].localeCompare(b.authors[0], 'pt-BR'));
      case 'year':
        return list.sort((a, b) => b.year - a.year);
      case 'popular': {
        const counts = LBQ.loanCountByWork(loans, copies);
        return list.sort((a, b) => (counts.get(b.id) ?? 0) - (counts.get(a.id) ?? 0));
      }
      default:
        return list.sort((a, b) => String(b.addedAt).localeCompare(String(a.addedAt)));
    }
  },

  /** Quantos empréstimos cada obra já teve (soma dos seus exemplares). */
  loanCountByWork(loans, copies) {
    const workOfCopy = new Map(copies.map((c) => [c.id, c.workId]));
    const out = new Map();
    for (const loan of loans) {
      const workId = workOfCopy.get(loan.copyId);
      if (workId === undefined) continue;
      out.set(workId, (out.get(workId) ?? 0) + 1);
    }
    return out;
  },

  /** Obras mais emprestadas, com a contagem. */
  mostBorrowed(works, loans, copies, limit = 5) {
    const counts = LBQ.loanCountByWork(loans, copies);
    return works
      .map((work) => ({ work, count: counts.get(work.id) ?? 0 }))
      .sort((a, b) => b.count - a.count)
      .slice(0, limit);
  },

  /** Novidades do acervo. */
  newArrivals(works, limit = 8) {
    return [...works].sort((a, b) => String(b.addedAt).localeCompare(String(a.addedAt))).slice(0, limit);
  },

  /** Obras do mesmo assunto, fora a própria. */
  relatedWorks(works, work, limit = 4) {
    return works
      .filter((w) => w.id !== work.id && w.subjectIds.some((s) => work.subjectIds.includes(s)))
      .slice(0, limit);
  },

  worksOfSubject(works, subjectId) {
    return works.filter((w) => w.subjectIds.includes(subjectId));
  },

  // =======================================================================
  // Painel e relatórios
  // =======================================================================

  loansOnDay(loans, dayMs) {
    const start = LBQ.startOfDay(dayMs);
    return loans.filter((l) => LBQ.startOfDay(new Date(l.lentAt).getTime()) === start).length;
  },

  returnsOnDay(loans, dayMs) {
    const start = LBQ.startOfDay(dayMs);
    return loans.filter(
      (l) => l.returnedAt !== null && LBQ.startOfDay(new Date(l.returnedAt).getTime()) === start
    ).length;
  },

  /** Empréstimos e devoluções por dia nos últimos `days` dias. */
  circulationByDay(loans, days, now) {
    const out = [];
    const today = LBQ.startOfDay(now);
    const lent = new Map();
    const back = new Map();

    for (const loan of loans) {
      const l = LBQ.startOfDay(new Date(loan.lentAt).getTime());
      lent.set(l, (lent.get(l) ?? 0) + 1);
      if (loan.returnedAt) {
        const r = LBQ.startOfDay(new Date(loan.returnedAt).getTime());
        back.set(r, (back.get(r) ?? 0) + 1);
      }
    }

    for (let i = days - 1; i >= 0; i--) {
      const day = today - i * DAY_MS;
      out.push({
        date: new Date(day).toISOString(),
        loans: lent.get(day) ?? 0,
        returns: back.get(day) ?? 0,
      });
    }
    return out;
  },

  /** Circulação agregada por mês nos últimos `months` meses. */
  circulationByMonth(loans, months, now) {
    const out = [];
    const ref = new Date(now);

    for (let i = months - 1; i >= 0; i--) {
      const d = new Date(ref.getFullYear(), ref.getMonth() - i, 1);
      const next = new Date(d.getFullYear(), d.getMonth() + 1, 1).getTime();
      const from = d.getTime();
      out.push({
        label: d.toISOString(),
        loans: loans.filter((l) => {
          const t = new Date(l.lentAt).getTime();
          return t >= from && t < next;
        }).length,
      });
    }
    return out;
  },

  /** Empréstimos por assunto — a obra com dois assuntos conta nos dois. */
  circulationBySubject(loans, copies, works, subjects) {
    const counts = LBQ.loanCountByWork(loans, copies);
    return subjects
      .map((subject) => ({
        subject,
        count: works
          .filter((w) => w.subjectIds.includes(subject.id))
          .reduce((sum, w) => sum + (counts.get(w.id) ?? 0), 0),
      }))
      .sort((a, b) => b.count - a.count);
  },

  /** Empréstimos por perfil de leitor. */
  circulationByProfile(loans, readers) {
    const profileOf = new Map(readers.map((r) => [r.id, r.profile]));
    const out = { aluno: 0, professor: 0, comunidade: 0 };
    for (const loan of loans) {
      const p = profileOf.get(loan.readerId);
      if (p) out[p] += 1;
    }
    return out;
  },

  /** Atraso médio, em dias, entre os empréstimos que atrasaram. */
  averageDelay(loans, now) {
    const late = loans.map((l) => LBQ.lateDaysOf(l, now)).filter((d) => d > 0);
    if (!late.length) return 0;
    return Math.round((late.reduce((a, b) => a + b, 0) / late.length) * 10) / 10;
  },

  /** Obras sem empréstimo há mais de `days` dias — o acervo parado. */
  idleWorks(works, loans, copies, days, now, limit = 8) {
    const workOfCopy = new Map(copies.map((c) => [c.id, c.workId]));
    const last = new Map();

    for (const loan of loans) {
      const workId = workOfCopy.get(loan.copyId);
      if (workId === undefined) continue;
      const current = last.get(workId);
      if (!current || loan.lentAt > current) last.set(workId, loan.lentAt);
    }

    return works
      .map((work) => {
        const lastLoanAt = last.get(work.id) ?? null;
        const from = lastLoanAt ? new Date(lastLoanAt).getTime() : new Date(work.addedAt).getTime();
        return { work, lastLoanAt, idleDays: LBQ.daysBetween(from, now) };
      })
      .filter((row) => row.idleDays >= days)
      .sort((a, b) => b.idleDays - a.idleDays)
      .slice(0, limit);
  },

  dashboardKpis(loans, copies, works, readers, fines, holds, rules, now) {
    return {
      loansToday: LBQ.loansOnDay(loans, now),
      returnsToday: LBQ.returnsOnDay(loans, now),
      overdue: LBQ.overdueLoans(loans, now).length,
      openFines: LBQ.openFineTotal(fines, loans, copies, works, readers, rules, now),
      activeLoans: LBQ.activeLoans(loans).length,
      readyHolds: holds.filter((h) => h.status === 'disponivel').length,
    };
  },

  /** Taxa de uso do acervo: exemplares fora / exemplares que circulam (0..1). */
  collectionUsage(copies, loans) {
    const circulating = copies.filter((c) => c.state !== 'manutencao' && c.state !== 'extraviado');
    if (!circulating.length) return 0;
    const out = LBQ.activeLoans(loans).length;
    return Math.min(1, out / circulating.length);
  },

  slugify,
};

window.LBQ = LBQ;

/** Formatadores expostos para as fábricas de página (fora do escopo do Alpine). */
window.lbFormat = {
  currency: (v) => formatCurrency(v ?? 0, i18n.lang),
  compact: (v) => formatCompact(v ?? 0, i18n.lang),
  currencyCompact: (v) => formatCurrencyCompact(v ?? 0, i18n.lang),
  number: (v) => formatNumber(v ?? 0, i18n.lang),
  percent: (v) => formatPercent(v ?? 0, i18n.lang),
  date: (iso) => (iso ? formatDate(iso, i18n.lang) : '—'),
  datetime: (iso) => (iso ? formatDateTime(iso, i18n.lang) : '—'),
  dayMonth: (iso) => (iso ? formatDayMonth(iso, i18n.lang) : '—'),
};

// ─── Magics de i18n e formatação ────────────────────────────────────────────
// Cada magic toca o `ui.lang` reativo para que x-text/x-bind rodem de novo
// quando o idioma muda (deixa a interface inteira reativa à troca de idioma).
const touchLang = () => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
};

Alpine.magic('t', () => (key, params) => {
  touchLang();
  return i18n.t(key, params);
});
Alpine.magic('tArray', () => (key) => {
  touchLang();
  return i18n.tArray(key);
});
Alpine.magic('lang', () => {
  touchLang();
  return i18n.lang;
});
/** Moeda com centavos — multa, débito e valor de reposição. */
Alpine.magic('money', () => (value) => {
  touchLang();
  return formatCurrency(value ?? 0, i18n.lang);
});
Alpine.magic('currency', () => (value) => {
  touchLang();
  return formatCurrency(value ?? 0, i18n.lang);
});
Alpine.magic('compact', () => (value) => {
  touchLang();
  return formatCompact(value ?? 0, i18n.lang);
});
Alpine.magic('number', () => (value) => {
  touchLang();
  return formatNumber(value ?? 0, i18n.lang);
});
Alpine.magic('percent', () => (value) => {
  touchLang();
  return formatPercent(value ?? 0, i18n.lang);
});
Alpine.magic('date', () => (iso) => {
  touchLang();
  return iso ? formatDate(iso, i18n.lang) : '—';
});
Alpine.magic('datetime', () => (iso) => {
  touchLang();
  return iso ? formatDateTime(iso, i18n.lang) : '—';
});
Alpine.magic('time', () => (iso) => {
  touchLang();
  return iso ? formatTime(iso, i18n.lang) : '—';
});
Alpine.magic('dayMonth', () => (iso) => {
  touchLang();
  return iso ? formatDayMonth(iso, i18n.lang) : '—';
});
/** Rótulo curto de mês, para o gráfico de circulação por mês. */
Alpine.magic('monthLabel', () => (iso) => {
  touchLang();
  const locale = i18n.lang === 'pt-BR' ? 'pt-BR' : i18n.lang === 'es' ? 'es-ES' : 'en-US';
  return new Intl.DateTimeFormat(locale, { month: 'short' }).format(new Date(iso));
});
/** Consultas derivadas, disponíveis em qualquer expressão do Alpine. */
Alpine.magic('q', () => LBQ);
/** Imagem determinística por semente. */
Alpine.magic('img', () => (seed, w, h) => lbImage(seed, w, h));

// ===========================================================================
// Relógio compartilhado — o `useNow()` do React
//
// Tudo que depende de "hoje" — prazo, atraso, validade da reserva, multa em
// aberto — lê daqui. Existe **um único** temporizador para a página inteira, e
// é ele que garante que o prazo de um card e a multa da linha ao lado foram
// calculados no mesmo instante. 30 s basta: o vertical trabalha em
// granularidade de dia.
// ===========================================================================
Alpine.store('clock', {
  now: Date.now(),
  init() {
    setInterval(() => {
      this.now = Date.now();
    }, 30000);
  },
});

// ─── UI store — chave: lb-ui ────────────────────────────────────────────────
let toastId = 0;
const savedUi = load('lb-ui', {});
Alpine.store('ui', {
  darkMode: savedUi.darkMode ?? false,
  sidebarCollapsed: savedUi.sidebarCollapsed ?? false,
  sidebarMobileOpen: false,
  toasts: [],
  cookiesAccepted: savedUi.cookiesAccepted ?? false,
  showCookieBanner: false,
  /** Grade ou lista na busca do acervo — persistido. */
  catalogView: savedUi.catalogView ?? 'grid',
  lang: i18n.lang,

  init() {
    this.applyTheme();
    Alpine.effect(() => {
      this.darkMode;
      this.sidebarCollapsed;
      this.cookiesAccepted;
      this.catalogView;
      this.applyTheme();
      save('lb-ui', {
        darkMode: this.darkMode,
        sidebarCollapsed: this.sidebarCollapsed,
        cookiesAccepted: this.cookiesAccepted,
        catalogView: this.catalogView,
      });
    });
    document.addEventListener('i18n:changed', (e) => {
      this.lang = e.detail.lang;
    });
    if (!this.cookiesAccepted) {
      setTimeout(() => this.openCookieBanner(), 800);
    }
  },
  applyTheme() {
    const root = document.documentElement;
    if (this.darkMode) root.classList.add('dark');
    else root.classList.remove('dark');
  },
  toggleDarkMode() {
    this.darkMode = !this.darkMode;
  },
  setDarkMode(v) {
    this.darkMode = v;
  },
  toggleSidebar() {
    this.sidebarCollapsed = !this.sidebarCollapsed;
  },
  toggleSidebarMobile(v) {
    this.sidebarMobileOpen = v !== undefined ? v : !this.sidebarMobileOpen;
  },
  setCatalogView(view) {
    this.catalogView = view;
  },
  setLang(lang) {
    i18n.setLang(lang);
    this.lang = lang;
  },
  get languages() {
    return LANGUAGES;
  },
  get currentLanguage() {
    return LANGUAGES.find((l) => l.code === this.lang) || LANGUAGES[0];
  },

  notify(message, type = 'info', duration = 4000) {
    const id = ++toastId;
    this.toasts.push({ id, message, type, duration });
    setTimeout(() => this.dismissToast(id), duration);
  },
  notifySuccess(m) {
    this.notify(m, 'success');
  },
  notifyError(m) {
    this.notify(m, 'error');
  },
  notifyWarning(m) {
    this.notify(m, 'warning');
  },
  dismissToast(id) {
    const i = this.toasts.findIndex((t) => t.id === id);
    if (i !== -1) this.toasts.splice(i, 1);
  },
  acceptCookies() {
    this.cookiesAccepted = true;
    this.showCookieBanner = false;
  },
  declineCookies() {
    this.cookiesAccepted = false;
    this.showCookieBanner = false;
  },
  openCookieBanner() {
    this.showCookieBanner = true;
  },
  closeCookieBanner() {
    this.showCookieBanner = false;
  },
});

// ─── Auth store — chave: lb-auth (demo bibliotecario@acervo.com / demo123) ───
Alpine.store('auth', {
  user: load('lb-auth', { user: null }).user ?? null,

  init() {
    // A sessão do Laravel é a fonte da verdade: entrou pelo /login, o store
    // acompanha; saiu, o store esvazia.
    this.user = LB.user ?? null;
    Alpine.effect(() => {
      this.user;
      save('lb-auth', { user: this.user });
    });
  },
  get isAuthenticated() {
    return this.user !== null;
  },
  setUser(user) {
    this.user = user;
  },
  logout() {
    this.user = null;
  },
  updateProfile(patch) {
    if (!this.user) return;
    this.user = { ...this.user, ...patch };
  },
  get initials() {
    if (!this.user) return '?';
    return this.user.name
      .split(' ')
      .slice(0, 2)
      .map((w) => (w[0] || '').toUpperCase())
      .join('');
  },
});

// ===========================================================================
// Library store — chave: lb-data
//
// Espelha library/react src/stores/library.ts: acervo, exemplares, leitores,
// empréstimos, reservas e multas, com as mesmas ações de balcão (emprestar,
// devolver, renovar, reservar, dar baixa) e os mesmos motivos de recusa.
// ===========================================================================
function seedLibrary() {
  return {
    subjects: clone(LB.subjects || []),
    branches: clone(LB.branches || []),
    works: clone(LB.works || []),
    copies: clone(LB.copies || []),
    readers: clone(LB.readers || []),
    loans: clone(LB.loans || []),
    holds: clone(LB.holds || []),
    fines: clone(LB.fines || []),
    rules: clone(LB.rules || {}),
    seededAt: LB.seededAt || Date.now(),
  };
}

/**
 * A semente nasce com datas relativas a "agora": vencimentos, atrasos e a
 * validade das reservas. Guardada por muito tempo no navegador, a demonstração
 * viraria uma biblioteca inteira em atraso — por isso é refeita depois de um dia.
 */
const SEED_TTL_MS = LB.seedTtlMs || 24 * 3600000;
const savedLibrary = load('lb-data', null);
const freshEnough =
  savedLibrary &&
  Array.isArray(savedLibrary.works) &&
  Date.now() - (savedLibrary.seededAt || 0) <= SEED_TTL_MS;

Alpine.store('library', {
  ...(freshEnough ? savedLibrary : seedLibrary()),

  init() {
    Alpine.effect(() => {
      // Toca cada coleção para o efeito reagir a qualquer alteração.
      this.works.length;
      this.copies.length;
      this.readers.length;
      this.loans.length;
      this.holds.length;
      this.fines.length;
      this.rules.finePerDay;
      this.seededAt;
      save(
        'lb-data',
        {
          subjects: this.subjects,
          branches: this.branches,
          works: this.works,
          copies: this.copies,
          readers: this.readers,
          loans: this.loans,
          holds: this.holds,
          fines: this.fines,
          rules: this.rules,
          seededAt: this.seededAt,
        },
        1
      );
    });
    // Uma única passada na fila ao abrir: as reservas separadas que perderam a
    // validade cedem a vez antes de qualquer tela ler os dados. O "agora" é
    // resolvido aqui, uma vez, e entra como parâmetro.
    this.refreshHolds(Date.now());
  },

  // ---- Atalhos que fecham sobre as próprias coleções ---------------------
  // O Blade fica legível sem repetir seis listas em cada expressão; a conta em
  // si continua nas funções puras de LBQ.
  availability(workId) {
    return LBQ.availabilityOf(this.copies, this.loans, workId);
  },
  availableCopies(workId) {
    return LBQ.availableCopies(this.copies, this.loans, workId);
  },
  copiesOf(workId) {
    return LBQ.copiesOfWork(this.copies, workId);
  },
  work(id) {
    return LBQ.workById(this.works, id);
  },
  workBySlug(slug) {
    return LBQ.workBySlug(this.works, slug);
  },
  reader(id) {
    return LBQ.readerById(this.readers, id);
  },
  copy(id) {
    return LBQ.copyById(this.copies, id);
  },
  subject(id) {
    return LBQ.subjectById(this.subjects, id);
  },
  workOfLoan(loan) {
    const copy = loan ? LBQ.copyById(this.copies, loan.copyId) : undefined;
    return copy ? LBQ.workById(this.works, copy.workId) : undefined;
  },
  /** Multa recalculada na data recebida, com a memória do cálculo. */
  fineOf(loanId, at) {
    return LBQ.fineFor(this.loans, this.copies, this.works, this.readers, this.rules, loanId, at);
  },
  debtOf(readerId, at) {
    return LBQ.readerDebt(
      this.loans,
      this.copies,
      this.works,
      this.readers,
      this.fines,
      this.rules,
      readerId,
      at
    );
  },
  renewCheck(loanId, at) {
    return LBQ.canRenew(this.loans, this.holds, this.copies, this.readers, this.rules, loanId, at);
  },
  termOf(profile) {
    return this.rules.term[profile];
  },

  // ---- Acervo -----------------------------------------------------------
  saveWork(patch) {
    const list = this.works;
    if (patch.id) {
      const updated = list.map((w) => (w.id === patch.id ? { ...w, ...patch } : w));
      this.works = updated;
      return updated.find((w) => w.id === patch.id);
    }
    const id = nextId(list);
    const title = patch.title ?? 'Nova obra';
    const created = {
      id,
      slug: patch.slug || slugify(title) || `obra-${id}`,
      isbn: patch.isbn ?? '',
      title,
      subtitle: patch.subtitle ?? '',
      authors: patch.authors ?? [],
      publisher: patch.publisher ?? '',
      year: patch.year ?? new Date().getFullYear(),
      edition: patch.edition ?? '1ª edição',
      language: patch.language ?? 'pt-BR',
      pages: patch.pages ?? 0,
      synopsis: patch.synopsis ?? '',
      subjectIds: patch.subjectIds ?? [],
      coverSeed: patch.coverSeed || `capa-${slugify(title)}`,
      replacementValue: patch.replacementValue ?? 80,
      addedAt: patch.addedAt ?? new Date().toISOString(),
    };
    this.works = [...list, created];
    return created;
  },

  removeWork(id) {
    const copyIds = this.copies.filter((c) => c.workId === id).map((c) => c.id);
    const loanIds = this.loans.filter((l) => copyIds.includes(l.copyId)).map((l) => l.id);
    this.works = this.works.filter((w) => w.id !== id);
    this.copies = this.copies.filter((c) => c.workId !== id);
    this.loans = this.loans.filter((l) => !copyIds.includes(l.copyId));
    this.holds = this.holds.filter((h) => h.workId !== id);
    this.fines = this.fines.filter((f) => !loanIds.includes(f.loanId));
  },

  saveCopy(patch) {
    const list = this.copies;
    if (patch.id) {
      const updated = list.map((c) => (c.id === patch.id ? { ...c, ...patch } : c));
      this.copies = updated;
      return updated.find((c) => c.id === patch.id);
    }
    const id = nextId(list);
    const created = {
      id,
      workId: patch.workId ?? this.works[0]?.id ?? 1,
      tombo: patch.tombo || `T-${String(id).padStart(5, '0')}`,
      state: patch.state ?? 'acervo',
      shelf: patch.shelf ?? '',
      acquiredAt: patch.acquiredAt ?? new Date().toISOString(),
      note: patch.note,
    };
    this.copies = [...list, created];
    return created;
  },

  removeCopy(id) {
    const loanIds = this.loans.filter((l) => l.copyId === id).map((l) => l.id);
    this.copies = this.copies.filter((c) => c.id !== id);
    this.loans = this.loans.filter((l) => l.copyId !== id);
    this.fines = this.fines.filter((f) => !loanIds.includes(f.loanId));
  },

  /** Baixa/retorno do exemplar: manutenção, extravio ou volta ao acervo. */
  setCopyState(id, state, note) {
    this.copies = this.copies.map((c) => (c.id === id ? { ...c, state, note: note ?? c.note } : c));
  },

  // ---- Leitores ---------------------------------------------------------
  saveReader(patch) {
    const list = this.readers;
    if (patch.id) {
      const updated = list.map((r) => (r.id === patch.id ? { ...r, ...patch } : r));
      this.readers = updated;
      return updated.find((r) => r.id === patch.id);
    }
    const id = nextId(list);
    const created = {
      id,
      name: patch.name ?? 'Novo leitor',
      email: patch.email ?? '',
      avatar: patch.avatar ?? '',
      document: patch.document ?? '',
      profile: patch.profile ?? 'comunidade',
      registration: patch.registration ?? `COM-${String(10000 + id)}`,
      joinedAt: patch.joinedAt ?? new Date().toISOString(),
      active: patch.active ?? true,
    };
    this.readers = [...list, created];
    return created;
  },

  toggleReaderActive(id) {
    this.readers = this.readers.map((r) => (r.id === id ? { ...r, active: !r.active } : r));
  },

  // ---- Circulação -------------------------------------------------------
  /**
   * Empréstimo: o prazo vem do perfil do leitor, e o resultado carrega qual
   * regra foi aplicada. Um exemplar separado para uma reserva só sai para o
   * leitor daquela reserva.
   */
  lend(copyId, readerId, at, lentBy = 'Balcão') {
    const copy = LBQ.copyById(this.copies, copyId);
    const reader = LBQ.readerById(this.readers, readerId);
    if (!copy || !reader) return { ok: false, reason: 'sem-exemplar' };

    if (!reader.active) return { ok: false, reason: 'suspenso' };
    if (copy.state === 'manutencao' || copy.state === 'extraviado') {
      return { ok: false, reason: 'sem-exemplar' };
    }
    if (LBQ.activeLoanOfCopy(this.loans, copyId)) return { ok: false, reason: 'exemplar-ocupado' };

    // Exemplar separado no balcão pertence a quem está com a reserva.
    const ready = this.holds.find((h) => h.workId === copy.workId && h.status === 'disponivel');
    if (ready && ready.readerId !== readerId) {
      const holder = LBQ.readerById(this.readers, ready.readerId);
      return { ok: false, reason: 'reservado', holderName: holder?.name ?? '' };
    }

    const term = this.rules.term[reader.profile];
    const inHand = LBQ.activeLoansOfReader(this.loans, readerId).length;
    if (inHand >= term.maxItems) {
      return { ok: false, reason: 'limite-itens', inHand, maxItems: term.maxItems };
    }

    const applied = LBQ.dueDateFor(reader.profile, at, this.rules);
    const loan = {
      id: nextId(this.loans),
      copyId,
      readerId,
      lentAt: new Date(at).toISOString(),
      dueAt: applied.dueAt,
      returnedAt: null,
      renewals: 0,
      lentBy,
    };

    // A reserva do próprio leitor é dada por cumprida.
    this.holds =
      ready && ready.readerId === readerId
        ? this.holds.map((h) => (h.id === ready.id ? { ...h, status: 'retirada' } : h))
        : this.holds;
    this.loans = [...this.loans, loan];
    this.copies = this.copies.map((c) => (c.id === copyId ? { ...c, state: 'emprestado' } : c));

    return {
      ok: true,
      loan,
      applied: {
        profile: reader.profile,
        days: applied.days,
        maxItems: applied.maxItems,
        dueAt: applied.dueAt,
        skippedSunday: applied.skippedSunday,
      },
    };
  },

  /**
   * Devolução: calcula a multa na data recebida, devolve o exemplar ao acervo e
   * faz a fila da obra andar — quem não buscou perde a vez, a próxima passa a
   * "disponível para retirada".
   */
  returnCopy(loanId, at) {
    const loan = LBQ.loanById(this.loans, loanId);
    if (!loan || loan.returnedAt !== null) return { ok: false };

    const copy = LBQ.copyById(this.copies, loan.copyId);
    if (!copy) return { ok: false };

    const breakdown = LBQ.fineFor(
      this.loans,
      this.copies,
      this.works,
      this.readers,
      this.rules,
      loanId,
      at
    );

    const returnedAt = new Date(at).toISOString();
    const loans = this.loans.map((l) => (l.id === loanId ? { ...l, returnedAt } : l));

    // Só registra multa quando de fato houve atraso.
    let fines = this.fines;
    if (breakdown.lateDays > 0 && !this.fines.some((f) => f.loanId === loanId)) {
      fines = [
        ...this.fines,
        breakdown.exempt
          ? {
              id: nextId(this.fines),
              loanId,
              status: 'isenta',
              settledAt: returnedAt,
              waivedReason: 'Perfil isento de multa pelo regulamento',
            }
          : { id: nextId(this.fines), loanId, status: 'aberta', settledAt: null },
      ];
    }

    const promotion = LBQ.promoteHold(this.holds, copy.workId, at, this.rules);

    this.loans = loans;
    this.fines = fines;
    this.holds = promotion.holds;
    this.copies = this.copies.map((c) => (c.id === copy.id ? { ...c, state: 'acervo' } : c));

    return {
      ok: true,
      loan: { ...loan, returnedAt },
      fine: breakdown,
      promoted: promotion.promoted,
      expired: promotion.expired,
    };
  },

  /** Renovação: recusa com fila, limite ou atraso — e diz por quê. */
  renew(loanId, at) {
    const check = LBQ.canRenew(
      this.loans,
      this.holds,
      this.copies,
      this.readers,
      this.rules,
      loanId,
      at
    );
    if (!check.ok) {
      return {
        ok: false,
        reason: check.reason,
        waiting: check.waiting,
        used: check.used,
        max: check.max,
        lateDays: check.lateDays,
      };
    }

    const loan = LBQ.loanById(this.loans, loanId);
    const reader = LBQ.readerById(this.readers, loan.readerId);
    // Conta a partir do vencimento atual: renovar não encurta o prazo.
    const applied = LBQ.dueDateFor(reader.profile, new Date(loan.dueAt).getTime(), this.rules);

    this.loans = this.loans.map((l) =>
      l.id === loanId ? { ...l, dueAt: applied.dueAt, renewals: l.renewals + 1 } : l
    );

    return {
      ok: true,
      used: loan.renewals + 1,
      max: applied.maxRenewals,
      dueAt: applied.dueAt,
      skippedSunday: applied.skippedSunday,
    };
  },

  // ---- Reservas ---------------------------------------------------------
  createHold(workId, readerId, at) {
    const work = LBQ.workById(this.works, workId);
    if (!work) return null;
    // Já está na fila desta obra.
    if (
      this.holds.some(
        (h) =>
          h.workId === workId &&
          h.readerId === readerId &&
          (h.status === 'fila' || h.status === 'disponivel')
      )
    ) {
      return null;
    }

    const free = LBQ.availableCopies(this.copies, this.loans, workId).length > 0;
    const noQueue = !this.holds.some(
      (h) => h.workId === workId && (h.status === 'fila' || h.status === 'disponivel')
    );
    // Há exemplar livre e ninguém na frente: a reserva já nasce separada.
    const ready = free && noQueue;

    const hold = {
      id: nextId(this.holds),
      workId,
      readerId,
      createdAt: new Date(at).toISOString(),
      status: ready ? 'disponivel' : 'fila',
      readyAt: ready ? new Date(at).toISOString() : null,
      expiresAt: ready ? new Date(at + this.rules.holdValidDays * DAY_MS).toISOString() : null,
    };

    this.holds = [...this.holds, hold];
    return hold;
  },

  cancelHold(holdId) {
    this.holds = this.holds.map((h) => (h.id === holdId ? { ...h, status: 'cancelada' } : h));
  },

  /** Marca a reserva separada como retirada (o leitor buscou). */
  pickUpHold(holdId, at) {
    const hold = this.holds.find((h) => h.id === holdId);
    if (!hold) return;
    const holds = this.holds.map((h) => (h.id === holdId ? { ...h, status: 'retirada' } : h));
    // Com o balcão livre, a fila daquela obra pode andar.
    this.holds = LBQ.promoteHold(holds, hold.workId, at, this.rules).holds;
  },

  /** Expira as vencidas e promove a próxima em toda a biblioteca. */
  refreshHolds(at) {
    const result = LBQ.refreshAllHolds(this.holds, at, this.rules);
    if (!result.promoted && !result.expired.length) return result;
    this.holds = result.holds;
    return result;
  },

  // ---- Multas -----------------------------------------------------------
  settleFine(fineId, status, at, reason) {
    this.fines = this.fines.map((f) =>
      f.id === fineId
        ? {
            ...f,
            status,
            settledAt: status === 'aberta' ? null : new Date(at).toISOString(),
            waivedReason: status === 'isenta' ? (reason ?? f.waivedReason) : undefined,
          }
        : f
    );
  },

  updateRules(patch) {
    this.rules = { ...this.rules, ...patch };
  },

  reset() {
    Object.assign(this, seedLibrary());
  },
});

Alpine.start();
