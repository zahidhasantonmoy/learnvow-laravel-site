import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/auth/data/session_controller.dart';
import '../../features/engagement/data/engagement_repository.dart';
import '../../features/reader/data/reader_repository.dart';
import '../../features/reader/models/reader_models.dart';
import '../l10n/l10n.dart';
import '../network/api_exception.dart';
import '../theme/app_colors.dart';
import 'common.dart';

Future<void> showDictionarySheet(
  BuildContext context,
  WidgetRef ref, {
  String? initialWord,
  String? bookSlug,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (sheetContext) => _DictionarySheet(
      ref: ref,
      initialWord: initialWord,
      bookSlug: bookSlug,
    ),
  );
}

class _DictionarySheet extends ConsumerStatefulWidget {
  const _DictionarySheet({required this.ref, this.initialWord, this.bookSlug});

  final WidgetRef ref;
  final String? initialWord;
  final String? bookSlug;

  @override
  ConsumerState<_DictionarySheet> createState() => _DictionarySheetState();
}

class _DictionarySheetState extends ConsumerState<_DictionarySheet> {
  late final TextEditingController _word;
  DictionaryResult? _result;
  bool _loading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _word = TextEditingController(text: widget.initialWord ?? '');
    if (widget.initialWord != null && widget.initialWord!.trim().isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _lookup());
    }
  }

  @override
  void dispose() {
    _word.dispose();
    super.dispose();
  }

  Future<void> _lookup() async {
    final term = _word.text.trim();
    if (term.isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await ref.read(readerRepositoryProvider).lookupWord(term);
      if (mounted) setState(() => _result = result);
    } catch (error) {
      if (mounted) {
        setState(() => _error = error is ApiException ? friendlyError(context, error) : context.l10n.errorGeneric);
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _saveWord() async {
    final result = _result;
    if (result == null || result.entry == null) return;
    if (!ref.read(isLoggedInProvider)) {
      if (mounted) showAppSnack(context, context.l10n.loginRequired, error: true);
      return;
    }
    try {
      await ref.read(engagementRepositoryProvider).addVocabulary(
            word: result.entry!.word.isEmpty ? result.word : result.entry!.word,
            bookSlug: widget.bookSlug,
            meaningBn: result.entry!.meaningBn,
            meaningEn: result.entry!.meaningEn,
          );
      if (mounted) showAppSnack(context, context.l10n.addedToLibrary);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final entry = _result?.entry;
    return Padding(
      padding: EdgeInsets.fromLTRB(18, 6, 18, MediaQuery.of(context).viewInsets.bottom + 20),
      child: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(l10n.dictionary, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _word,
                    autofocus: widget.initialWord == null,
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => _lookup(),
                    decoration: InputDecoration(labelText: l10n.lookupWord),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(onPressed: _loading ? null : _lookup, icon: const Icon(Icons.search_rounded)),
              ],
            ),
            if (_loading) const Padding(padding: EdgeInsets.all(18), child: Center(child: CircularProgressIndicator())),
            if (_error != null) Padding(padding: const EdgeInsets.only(top: 12), child: Text(_error!, style: const TextStyle(color: AppColors.error))),
            if (_result != null && !_loading) ...[
              const SizedBox(height: 14),
              if (entry != null)
                InfoCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text(entry.word, style: Theme.of(context).textTheme.titleLarge)),
                          if (_result!.offline)
                            Text(context.isBengali ? 'ক্যাশ করা' : 'Cached', style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                      if (entry.pronunciation != null) Text(entry.pronunciation!, style: Theme.of(context).textTheme.bodySmall),
                      if (entry.partOfSpeech != null) Text(entry.partOfSpeech!, style: Theme.of(context).textTheme.labelMedium),
                      const SizedBox(height: 8),
                      if (entry.meaningBn != null) Text(entry.meaningBn!, style: Theme.of(context).textTheme.bodyLarge),
                      if (entry.meaningEn != null) Text(entry.meaningEn!, style: Theme.of(context).textTheme.bodyMedium),
                      if (entry.exampleBn != null) ...[
                        const SizedBox(height: 6),
                        Text(entry.exampleBn!, style: Theme.of(context).textTheme.bodySmall),
                      ],
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        onPressed: _saveWord,
                        icon: const Icon(Icons.bookmark_add_outlined),
                        label: Text(l10n.addToCollection),
                      ),
                    ],
                  ),
                )
              else
                InfoCard(
                  child: Text(
                    _result!.offline
                        ? l10n.unavailableOffline
                        : l10n.noDefinitions,
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }
}
