import { View } from 'react-native';
import { Booking, money } from '../lib/api';
import { C } from '../lib/theme';
import { Avatar, Card, Pill, Row, T } from './ui';

export function BookingCard({ b, onPress, walkerView }: { b: Booking; onPress: () => void; walkerView?: boolean }) {
  return (
    <Card flat onPress={onPress}>
      <Row>
        <Avatar uri={b.pet?.photo} text={b.pet?.emoji} bg={C.sun} size={54} />
        <View style={{ flex: 1, gap: 3 }}>
          <Row style={{ flexWrap: 'wrap', gap: 6 }}>
            <T h={3}>{b.pet?.name}</T>
            {!(walkerView && b.status === 'searching') ? <Pill status={b.status} label={b.status_label} /> : null}
            {b.type === 'instant' ? <Pill label="⚡ Instant" color={C.sun} /> : null}
          </Row>
          <T muted numberOfLines={1} style={{ fontSize: 13 }}>{b.start_label} · {b.hours}h · {walkerView ? '📍 ' + b.area : b.walker?.name ?? 'Walker TBD'}</T>
        </View>
        <View style={{ alignItems: 'flex-end' }}>
          <T h={3}>{money(walkerView ? b.walker_earning : b.total)}</T>
          {walkerView ? <T muted style={{ fontSize: 11 }}>you earn</T> : null}
        </View>
      </Row>
    </Card>
  );
}
